<?php

namespace App\Services;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use RuntimeException;

class ModuleContractService
{
    private const REQUIRED_LIFECYCLE = ['install', 'enable', 'disable', 'upgrade', 'uninstall'];

    private const ALLOWED_CONTRACT_STATUSES = ['production-safe-example', 'marketplace-reviewed'];

    private const ALLOWED_EXTENSION_POINTS = [
        'admin.web',
        'admin.api',
        'webhooks.events',
        'settings.view',
        'navigation.admin',
    ];

    /**
     * @return array<int, array<string, mixed>>
     */
    public function manifests(): array
    {
        $modulesPath = base_path('Modules');

        if (!File::isDirectory($modulesPath)) {
            return [];
        }

        return collect(File::directories($modulesPath))
            ->map(fn (string $modulePath) => $this->manifestFromPath($modulePath))
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function manifest(string $moduleName): array
    {
        $modulePath = base_path("Modules/{$moduleName}");
        $manifest = $this->manifestFromPath($modulePath);

        if ($manifest === null) {
            throw new RuntimeException("Module [{$moduleName}] does not define module.json.");
        }

        return $manifest;
    }

    /**
     * @return list<string>
     */
    public function validate(array $manifest): array
    {
        $errors = [];

        foreach (['name', 'alias', 'description', 'version', 'providers', 'files', 'contract'] as $key) {
            if (!array_key_exists($key, $manifest)) {
                $errors[] = "Missing required key [{$key}].";
            }
        }

        if (!preg_match('/^[A-Z][A-Za-z0-9]+$/', (string) ($manifest['name'] ?? ''))) {
            $errors[] = 'Module name must be StudlyCase alphanumeric.';
        }

        if (!preg_match('/^[a-z][a-z0-9-]*$/', (string) ($manifest['alias'] ?? ''))) {
            $errors[] = 'Module alias must be lower-kebab-case.';
        }

        if (trim((string) ($manifest['description'] ?? '')) === '') {
            $errors[] = 'Module description is required for operator review.';
        }

        if (!preg_match('/^\d+\.\d+\.\d+$/', (string) ($manifest['version'] ?? ''))) {
            $errors[] = 'Module version must use MAJOR.MINOR.PATCH semver.';
        }

        if (!is_array($manifest['providers'] ?? null) || $manifest['providers'] === []) {
            $errors[] = 'At least one service provider must be declared.';
        }

        $contract = is_array($manifest['contract'] ?? null) ? $manifest['contract'] : [];

        if (!in_array(($contract['status'] ?? null), self::ALLOWED_CONTRACT_STATUSES, true)) {
            $errors[] = 'Contract status must be production-safe-example or marketplace-reviewed.';
        }

        $lifecycle = Arr::wrap($contract['lifecycle'] ?? []);
        foreach (self::REQUIRED_LIFECYCLE as $step) {
            if (!in_array($step, $lifecycle, true)) {
                $errors[] = "Lifecycle step [{$step}] must be documented.";
            }
        }

        $extensionPoints = Arr::wrap($contract['extension_points'] ?? []);
        foreach ($extensionPoints as $point) {
            if (!in_array($point, self::ALLOWED_EXTENSION_POINTS, true)) {
                $errors[] = "Extension point [{$point}] is not supported.";
            }
        }

        $permissions = Arr::wrap($contract['permissions'] ?? []);
        if ($permissions === []) {
            $errors[] = 'At least one permission gate must be declared.';
        }

        $webMiddleware = Arr::wrap(Arr::get($contract, 'routes.web.middleware', []));
        if (!$this->containsAll($webMiddleware, ['auth', 'verified', 'can:manage settings'])) {
            $errors[] = 'Web routes must require auth, verified users, and an explicit permission gate.';
        }

        $apiMiddleware = Arr::wrap(Arr::get($contract, 'routes.api.middleware', []));
        if (!$this->containsAll($apiMiddleware, ['auth:sanctum', 'can:manage settings'])) {
            $errors[] = 'API routes must require Sanctum auth and an explicit permission gate.';
        }

        $webPrefix = (string) Arr::get($contract, 'routes.web.prefix', '');
        if (!str_starts_with($webPrefix, 'admin/modules/')) {
            $errors[] = 'Web route prefix must live under admin/modules/{alias}.';
        }

        $apiPrefix = (string) Arr::get($contract, 'routes.api.prefix', '');
        if (!str_starts_with($apiPrefix, 'api/v1/admin/modules/')) {
            $errors[] = 'API route prefix must live under api/v1/admin/modules/{alias}.';
        }

        if (Arr::get($contract, 'security.allows_inline_scripts') !== false) {
            $errors[] = 'Modules must not allow inline scripts.';
        }

        if (Arr::get($contract, 'security.allows_external_network_calls') !== false) {
            $errors[] = 'Example modules must not make external network calls.';
        }

        return $errors;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function manifestFromPath(string $modulePath): ?array
    {
        $manifestPath = $modulePath . DIRECTORY_SEPARATOR . 'module.json';

        if (!File::exists($manifestPath)) {
            return null;
        }

        $decoded = json_decode(File::get($manifestPath), true);

        if (!is_array($decoded)) {
            throw new RuntimeException("Module manifest [{$manifestPath}] is not valid JSON.");
        }

        return $decoded;
    }

    /**
     * @param list<string> $values
     * @param list<string> $required
     */
    private function containsAll(array $values, array $required): bool
    {
        foreach ($required as $value) {
            if (!in_array($value, $values, true)) {
                return false;
            }
        }

        return true;
    }
}
