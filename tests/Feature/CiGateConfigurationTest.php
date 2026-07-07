<?php

namespace Tests\Feature;

use Tests\TestCase;

class CiGateConfigurationTest extends TestCase
{
    public function test_ci_runs_php_83_suite_against_mysql_service(): void
    {
        $workflow = $this->ciWorkflow();
        $phpunit = file_get_contents(base_path('phpunit.ci.xml'));

        $this->assertStringContainsString('php-version: "8.3"', $workflow);
        $this->assertStringContainsString('image: mysql:8.4', $workflow);
        $this->assertStringContainsString('MYSQL_DATABASE: whmcs_test', $workflow);
        $this->assertStringContainsString('php artisan migrate:fresh --force --env=testing', $workflow);
        $this->assertStringContainsString('php ./vendor/bin/phpunit -c phpunit.ci.xml', $workflow);
        $this->assertStringContainsString('<env name="DB_HOST" value="127.0.0.1"/>', $phpunit);
        $this->assertStringContainsString('<env name="DB_SOCKET" value=""/>', $phpunit);
    }

    public function test_ci_builds_frontend_and_uploads_vite_artifact_without_sourcemaps(): void
    {
        $workflow = $this->ciWorkflow();

        $this->assertStringContainsString('npm ci', $workflow);
        $this->assertStringContainsString('npm run build', $workflow);
        $this->assertStringContainsString("find public/build -name '*.map'", $workflow);
        $this->assertStringContainsString('actions/upload-artifact@v4', $workflow);
        $this->assertStringContainsString('name: vite-build', $workflow);
        $this->assertStringContainsString('path: public/build', $workflow);
        $this->assertStringContainsString('if-no-files-found: error', $workflow);
    }

    private function ciWorkflow(): string
    {
        $path = base_path('.github/workflows/ci.yml');

        $this->assertFileExists($path);

        return file_get_contents($path);
    }
}
