<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class ValidateLaunchReadiness extends Command
{
    protected $signature = 'deploy:launch-readiness
        {--require-staging : Fail when external staging credentials or read checks are not ready}';

    protected $description = 'Validate local production launch gates and report external staging blockers.';

    /**
     * @var list<string>
     */
    private array $failures = [];

    /**
     * @var list<string>
     */
    private array $warnings = [];

    public function handle(): int
    {
        $this->info('Production launch readiness');

        $this->checkPhpRuntime();
        $this->checkProductionConfiguration();
        $this->checkQueueConfiguration();
        $this->checkBackupConfiguration();
        $this->checkBuildArtifacts();
        $this->checkCiAndMatrixGuards();
        $this->checkDeployCommands();
        $this->checkStagingProviders();

        foreach ($this->warnings as $warning) {
            $this->warn("[STAGING] {$warning}");
        }

        if ($this->failures !== []) {
            $this->error('Launch readiness failed:');

            foreach ($this->failures as $failure) {
                $this->line(" - {$failure}");
            }

            return Command::FAILURE;
        }

        $this->info('Local launch readiness gates passed.');

        if ($this->warnings !== []) {
            $this->warn('External staging evidence is still required before production traffic.');
        }

        return Command::SUCCESS;
    }

    private function checkPhpRuntime(): void
    {
        if (PHP_VERSION_ID < 80300) {
            $this->failures[] = 'PHP runtime must be 8.3 or newer.';
            return;
        }

        $this->line('[OK] PHP runtime is '.PHP_VERSION.'.');
    }

    private function checkProductionConfiguration(): void
    {
        $exitCode = Artisan::call('deploy:check-production');
        $output = trim(Artisan::output());

        if ($exitCode !== Command::SUCCESS) {
            $this->failures[] = 'deploy:check-production failed.'.($output !== '' ? " {$output}" : '');
            return;
        }

        $this->line('[OK] Production configuration gate passed.');
    }

    private function checkQueueConfiguration(): void
    {
        $connection = (string) config('queue.default');

        if (in_array($connection, ['sync', 'null'], true)) {
            $this->failures[] = 'QUEUE_CONNECTION must use an asynchronous driver before launch.';
            return;
        }

        $this->line("[OK] Queue driver [{$connection}] is asynchronous.");
    }

    private function checkBackupConfiguration(): void
    {
        $failureCount = count($this->failures);

        if (! filled(config('backup.backup.password'))) {
            $this->failures[] = 'BACKUP_ARCHIVE_PASSWORD must be set before launch.';
        }

        if (config('backup.backup.encryption') === 'none') {
            $this->failures[] = 'Backup archive encryption must not be disabled before launch.';
        }

        if (count($this->failures) === $failureCount) {
            $this->line('[OK] Backup encryption configuration is present.');
        }
    }

    private function checkBuildArtifacts(): void
    {
        $buildPath = public_path('build');
        $manifestPath = "{$buildPath}/manifest.json";

        if (! File::exists($manifestPath)) {
            $this->failures[] = 'Production build manifest public/build/manifest.json is missing; run npm run build.';
            return;
        }

        $sourceMaps = collect(File::allFiles($buildPath))
            ->filter(fn ($file): bool => Str::endsWith($file->getFilename(), '.map'))
            ->map(fn ($file): string => $file->getRelativePathname())
            ->values()
            ->all();

        if ($sourceMaps !== []) {
            $this->failures[] = 'Production build artifacts must not include sourcemaps: '.implode(', ', $sourceMaps);
            return;
        }

        $this->line('[OK] Production build artifacts exist and contain no sourcemaps.');
    }

    private function checkCiAndMatrixGuards(): void
    {
        $failureCount = count($this->failures);
        $requiredFiles = [
            '.github/workflows/ci.yml',
            'phpunit.ci.xml',
            'docs/PRODUCTION_LAUNCH_CHECKLIST.md',
            'docs/STAGING_TEST_MATRIX.md',
            'docs/STAGING_EVIDENCE_LOG.md',
            'scripts/aud035-staging-matrix.mjs',
            'tests/Feature/StagingTestMatrixTest.php',
        ];

        foreach ($requiredFiles as $path) {
            if (! File::exists(base_path($path))) {
                $this->failures[] = "Required launch guard file is missing: {$path}";
            }
        }

        $ci = File::exists(base_path('.github/workflows/ci.yml'))
            ? File::get(base_path('.github/workflows/ci.yml'))
            : '';
        $matrix = File::exists(base_path('docs/STAGING_TEST_MATRIX.md'))
            ? File::get(base_path('docs/STAGING_TEST_MATRIX.md'))
            : '';
        $checklist = File::exists(base_path('docs/PRODUCTION_LAUNCH_CHECKLIST.md'))
            ? File::get(base_path('docs/PRODUCTION_LAUNCH_CHECKLIST.md'))
            : '';

        foreach (['phpunit.ci.xml', 'npm run build', 'npm run audit:staging-matrix', "find public/build -name '*.map'"] as $needle) {
            if (! Str::contains($ci, $needle)) {
                $this->failures[] = "CI workflow must include {$needle}.";
            }
        }

        foreach (['Provider Readiness Matrix', 'Launch Gate Matrix', 'Required Evidence Log Fields'] as $heading) {
            if (! Str::contains($matrix, $heading)) {
                $this->failures[] = "Staging matrix must include {$heading}.";
            }
        }

        foreach (['Local Gates', 'External Staging Gates', 'deploy:launch-readiness --require-staging', 'deploy:validate-staging-evidence'] as $needle) {
            if (! Str::contains($checklist, $needle)) {
                $this->failures[] = "Production launch checklist must include {$needle}.";
            }
        }

        if (count($this->failures) === $failureCount) {
            $this->line('[OK] CI, staging matrix, and evidence guard files are present.');
        }
    }

    private function checkDeployCommands(): void
    {
        $failureCount = count($this->failures);
        $commands = array_keys(Artisan::all());

        foreach (['deploy:check-production', 'deploy:validate-staging-providers', 'deploy:probe-queue', 'deploy:verify-backup-restore', 'deploy:validate-staging-evidence'] as $command) {
            if (! in_array($command, $commands, true)) {
                $this->failures[] = "Required deploy command is not registered: {$command}";
            }
        }

        if (count($this->failures) === $failureCount) {
            $this->line('[OK] Required deploy commands are registered.');
        }
    }

    private function checkStagingProviders(): void
    {
        if (! $this->option('require-staging')) {
            Artisan::call('deploy:validate-staging-providers');

            $this->warnings[] = 'Provider validation was run without required external credentials; run with --require-staging after credentials are configured.';
            return;
        }

        $arguments = $this->option('require-staging')
            ? ['--require-credentials' => true, '--run-read-checks' => true]
            : [];

        $exitCode = Artisan::call('deploy:validate-staging-providers', $arguments);
        $output = trim(Artisan::output());

        if ($exitCode !== Command::SUCCESS) {
            $this->failures[] = 'External staging provider validation failed.'.($output !== '' ? " {$output}" : '');
            return;
        }

        $this->line('[OK] Staging provider readiness command passed.');

        $exitCode = Artisan::call('deploy:validate-staging-evidence');
        $output = trim(Artisan::output());

        if ($exitCode !== Command::SUCCESS) {
            $this->failures[] = 'Staging launch evidence validation failed.'.($output !== '' ? " {$output}" : '');
            return;
        }

        $this->line('[OK] Staging launch evidence log is complete.');
    }
}
