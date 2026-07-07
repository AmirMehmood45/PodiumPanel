<?php

namespace Tests\Feature;

use Tests\TestCase;

class StagingTestMatrixTest extends TestCase
{
    public function test_staging_matrix_records_ci_provider_and_launch_gates(): void
    {
        $matrix = $this->stagingMatrix();

        $requiredFragments = [
            '## CI Matrix',
            '## Provider Readiness Matrix',
            '## Launch Gate Matrix',
            'Release evidence log',
            'WHM/cPanel lifecycle',
            'Registrar Namecheap sandbox',
            'Stripe payments',
            'PayPal payments',
            'JazzCash payments',
            'Queue and scheduler',
            'Mail delivery',
            'Backup and restore',
            'deploy:validate-staging-providers --require-credentials --run-read-checks',
            'deploy:validate-staging-evidence',
            'deploy:probe-queue --timeout=60',
            'php ./vendor/bin/phpunit -c phpunit.ci.xml',
            'npm run audit:a11y',
            'npm run audit:staging-matrix',
        ];

        foreach ($requiredFragments as $fragment) {
            $this->assertStringContainsString($fragment, $matrix);
        }
    }

    public function test_staging_matrix_is_wired_to_npm_and_ci(): void
    {
        $package = json_decode(file_get_contents(base_path('package.json')), true, flags: JSON_THROW_ON_ERROR);
        $workflow = file_get_contents(base_path('.github/workflows/ci.yml'));

        $this->assertSame('node scripts/aud035-staging-matrix.mjs', $package['scripts']['audit:staging-matrix'] ?? null);
        $this->assertStringContainsString('npm run audit:staging-matrix', $workflow);
        $this->assertStringContainsString('php ./vendor/bin/phpunit -c phpunit.ci.xml', $workflow);
        $this->assertStringContainsString("find public/build -name '*.map'", $workflow);
    }

    public function test_staging_matrix_keeps_external_provider_audits_explicit(): void
    {
        $matrix = $this->stagingMatrix();

        foreach (['AUD-002', 'AUD-009', 'AUD-012', 'AUD-013', 'AUD-014', 'AUD-015', 'AUD-016', 'AUD-017', 'AUD-019', 'AUD-027', 'AUD-039', 'AUD-040', 'AUD-041', 'AUD-042', 'AUD-043', 'AUD-048'] as $auditId) {
            $this->assertStringContainsString($auditId, $matrix);
        }

        $this->assertStringContainsString('non-production credentials only', $matrix);
        $this->assertStringContainsString('Provider record', $matrix);
        $this->assertStringContainsString('Rollback', $matrix);
    }

    private function stagingMatrix(): string
    {
        $path = base_path('docs/STAGING_TEST_MATRIX.md');

        $this->assertFileExists($path);

        return file_get_contents($path);
    }
}
