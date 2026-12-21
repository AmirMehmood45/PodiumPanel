<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

class ModuleMarketplaceService
{
    public function __construct(private readonly ModuleContractService $contracts)
    {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function availablePackages(): array
    {
        $directory = $this->packagesDirectory();

        if (!File::isDirectory($directory)) {
            return [];
        }

        return collect(File::glob($directory . DIRECTORY_SEPARATOR . '*.zip'))
            ->map(function (string $path): array {
                try {
                    return $this->inspectPackage($path) + ['installable' => true, 'errors' => []];
                } catch (RuntimeException $exception) {
                    return [
                        'file' => basename($path),
                        'path' => $path,
                        'installable' => false,
                        'errors' => [$exception->getMessage()],
                    ];
                }
            })
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function installedModules(): array
    {
        $statuses = $this->moduleStatuses();

        return collect($this->contracts->manifests())
            ->map(fn (array $manifest): array => [
                'name' => $manifest['name'],
                'alias' => $manifest['alias'],
                'version' => $manifest['version'],
                'status' => Arr::get($manifest, 'contract.status'),
                'enabled' => (bool) ($statuses[$manifest['name']] ?? false),
                'errors' => $this->contracts->validate($manifest),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function inspectPackage(string $path): array
    {
        $path = $this->resolvePackagePath($path);
        $this->verifySignature($path);

        $zip = $this->openZip($path);
        $entries = $this->zipEntries($zip);
        $manifestEntry = $this->singleManifestEntry($entries);
        $moduleRoot = Str::before($manifestEntry, '/module.json');

        foreach ($entries as $entry) {
            $this->assertSafeArchiveEntry($entry);

            if ($entry !== $moduleRoot && !str_starts_with($entry, $moduleRoot . '/')) {
                throw new RuntimeException('Package archive must contain exactly one module root.');
            }
        }

        $manifest = json_decode((string) $zip->getFromName($manifestEntry), true);
        $zip->close();

        if (!is_array($manifest)) {
            throw new RuntimeException('Package module.json is not valid JSON.');
        }

        if (($manifest['name'] ?? null) !== $moduleRoot) {
            throw new RuntimeException('Package module root must match the manifest module name.');
        }

        $errors = $this->contracts->validate($manifest);
        if ($errors !== []) {
            throw new RuntimeException('Package contract validation failed: ' . implode(' ', $errors));
        }

        if (Arr::get($manifest, 'contract.status') !== 'marketplace-reviewed') {
            throw new RuntimeException('Marketplace packages must use the marketplace-reviewed contract status.');
        }

        return [
            'file' => basename($path),
            'path' => $path,
            'checksum' => hash_file('sha256', $path),
            'manifest' => $manifest,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function install(string $package, ?User $actor = null): array
    {
        $package = $this->resolvePackagePath($package);
        $inspection = $this->inspectPackage($package);
        $manifest = $inspection['manifest'];
        $moduleName = $manifest['name'];
        $destination = base_path("Modules/{$moduleName}");

        if (File::exists($destination)) {
            throw new RuntimeException("Module [{$moduleName}] is already installed.");
        }

        $temporaryDirectory = storage_path('app/module-installs/' . (string) Str::uuid());
        File::ensureDirectoryExists($temporaryDirectory);

        $zip = $this->openZip($package);
        $zip->extractTo($temporaryDirectory);
        $zip->close();

        File::ensureDirectoryExists(base_path('Modules'));
        File::moveDirectory($temporaryDirectory . DIRECTORY_SEPARATOR . $moduleName, $destination);
        File::deleteDirectory($temporaryDirectory);

        $statuses = $this->moduleStatuses();
        $statuses[$moduleName] = false;
        $this->writeModuleStatuses($statuses);

        ActivityLog::create([
            'user_id' => $actor?->id,
            'action' => 'Module marketplace install',
            'description' => "Installed marketplace module {$moduleName} {$manifest['version']} in disabled state.",
            'ip_address' => request()?->ip(),
            'user_agent' => request()?->userAgent(),
        ]);

        return $manifest;
    }

    public function enable(string $moduleName, ?User $actor = null): void
    {
        $manifest = $this->contracts->manifest($moduleName);
        $errors = $this->contracts->validate($manifest);

        if ($errors !== []) {
            throw new RuntimeException('Module contract validation failed: ' . implode(' ', $errors));
        }

        $statuses = $this->moduleStatuses();
        $statuses[$moduleName] = true;
        $this->writeModuleStatuses($statuses);

        ActivityLog::create([
            'user_id' => $actor?->id,
            'action' => 'Module enabled',
            'description' => "Enabled module {$moduleName}.",
            'ip_address' => request()?->ip(),
            'user_agent' => request()?->userAgent(),
        ]);
    }

    public function disable(string $moduleName, ?User $actor = null): void
    {
        $this->contracts->manifest($moduleName);

        $statuses = $this->moduleStatuses();
        $statuses[$moduleName] = false;
        $this->writeModuleStatuses($statuses);

        ActivityLog::create([
            'user_id' => $actor?->id,
            'action' => 'Module disabled',
            'description' => "Disabled module {$moduleName}.",
            'ip_address' => request()?->ip(),
            'user_agent' => request()?->userAgent(),
        ]);
    }

    private function packagesDirectory(): string
    {
        return (string) config('module_marketplace.packages_path', storage_path('app/module-marketplace'));
    }

    private function resolvePackagePath(string $path): string
    {
        $directory = realpath($this->packagesDirectory());
        $candidate = $path;

        if (!str_contains($path, DIRECTORY_SEPARATOR)) {
            $candidate = $this->packagesDirectory() . DIRECTORY_SEPARATOR . $path;
        }

        $resolved = realpath($candidate);

        if ($directory === false || $resolved === false || !str_starts_with($resolved, $directory . DIRECTORY_SEPARATOR)) {
            throw new RuntimeException('Package must exist under the configured module marketplace directory.');
        }

        if (!str_ends_with($resolved, '.zip')) {
            throw new RuntimeException('Module packages must be ZIP archives.');
        }

        return $resolved;
    }

    private function verifySignature(string $path): void
    {
        $key = (string) config('module_marketplace.signing_key', '');

        if ($key === '') {
            throw new RuntimeException('Module marketplace signing key is not configured.');
        }

        $checksumPath = $path . '.sha256';
        $signaturePath = $path . '.sig';

        if (!File::exists($checksumPath) || !File::exists($signaturePath)) {
            throw new RuntimeException('Module package checksum and signature sidecars are required.');
        }

        $checksum = hash_file('sha256', $path);
        $expectedChecksum = trim(File::get($checksumPath));
        $expectedSignature = hash_hmac('sha256', $checksum, $key);
        $signature = trim(File::get($signaturePath));

        if (!hash_equals($expectedChecksum, $checksum) || !hash_equals($expectedSignature, $signature)) {
            throw new RuntimeException('Module package signature verification failed.');
        }
    }

    private function openZip(string $path): ZipArchive
    {
        $zip = new ZipArchive();

        if ($zip->open($path) !== true) {
            throw new RuntimeException('Module package ZIP archive could not be opened.');
        }

        return $zip;
    }

    /**
     * @return list<string>
     */
    private function zipEntries(ZipArchive $zip): array
    {
        $entries = [];

        for ($index = 0; $index < $zip->numFiles; $index++) {
            $name = $zip->getNameIndex($index);

            if ($name !== false) {
                $entries[] = str_replace('\\', '/', $name);
            }
        }

        if ($entries === []) {
            throw new RuntimeException('Module package archive is empty.');
        }

        return $entries;
    }

    /**
     * @param list<string> $entries
     */
    private function singleManifestEntry(array $entries): string
    {
        $manifestEntries = array_values(array_filter(
            $entries,
            fn (string $entry): bool => substr_count($entry, '/') === 1 && str_ends_with($entry, '/module.json')
        ));

        if (count($manifestEntries) !== 1) {
            throw new RuntimeException('Module package must contain exactly one root module.json.');
        }

        return $manifestEntries[0];
    }

    private function assertSafeArchiveEntry(string $entry): void
    {
        $parts = explode('/', trim($entry, '/'));

        if ($entry === '' || str_starts_with($entry, '/') || preg_match('/^[A-Za-z]:/', $entry) === 1 || in_array('..', $parts, true)) {
            throw new RuntimeException('Module package contains an unsafe archive path.');
        }
    }

    /**
     * @return array<string, bool>
     */
    private function moduleStatuses(): array
    {
        $path = base_path('modules_statuses.json');

        if (!File::exists($path)) {
            return [];
        }

        $decoded = json_decode(File::get($path), true);

        return is_array($decoded) ? array_map('boolval', $decoded) : [];
    }

    /**
     * @param array<string, bool> $statuses
     */
    private function writeModuleStatuses(array $statuses): void
    {
        ksort($statuses);

        File::put(base_path('modules_statuses.json'), json_encode($statuses, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL);
    }
}
