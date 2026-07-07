<?php

namespace Tests\Feature;

use App\Models\Server;
use App\Services\WhmProvisioningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Mockery;
use Tests\TestCase;

class LaunchReadinessCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_launch_readiness_passes_local_gates_with_external_provider_warning(): void
    {
        $this->configureSafeLocalLaunchConfig();

        $this->artisan('deploy:launch-readiness')
            ->expectsOutputToContain('Production launch readiness')
            ->expectsOutputToContain('[OK] PHP runtime is')
            ->expectsOutputToContain('[OK] Production configuration gate passed.')
            ->expectsOutputToContain('[OK] Production build artifacts exist and contain no sourcemaps.')
            ->expectsOutputToContain('Provider validation was run without required external credentials')
            ->expectsOutputToContain('Local launch readiness gates passed.')
            ->assertExitCode(0);
    }

    public function test_launch_readiness_fails_when_production_config_is_unsafe(): void
    {
        $this->configureSafeLocalLaunchConfig();
        config(['app.debug' => true]);

        $this->artisan('deploy:launch-readiness')
            ->expectsOutputToContain('Launch readiness failed:')
            ->expectsOutputToContain('deploy:check-production failed.')
            ->expectsOutputToContain('APP_DEBUG must be false.')
            ->assertExitCode(1);
    }

    public function test_launch_readiness_rejects_production_sourcemaps(): void
    {
        $this->configureSafeLocalLaunchConfig();

        $sourceMap = public_path('build/aud036-test.map');
        File::put($sourceMap, '{}');

        try {
            $this->artisan('deploy:launch-readiness')
                ->expectsOutputToContain('Launch readiness failed:')
                ->expectsOutputToContain('Production build artifacts must not include sourcemaps: aud036-test.map')
                ->assertExitCode(1);
        } finally {
            File::delete($sourceMap);
        }
    }

    public function test_launch_readiness_can_require_external_staging_credentials(): void
    {
        $this->configureSafeLocalLaunchConfig();

        $this->artisan('deploy:launch-readiness --require-staging')
            ->expectsOutputToContain('Launch readiness failed:')
            ->expectsOutputToContain('External staging provider validation failed.')
            ->expectsOutputToContain('Overall status: PENDING external credentials.')
            ->assertExitCode(1);
    }

    public function test_launch_readiness_requires_completed_staging_evidence_after_credentials_are_ready(): void
    {
        $this->configureSafeLocalLaunchConfig();
        $this->configureReadyStagingProviderConfig();

        Server::create([
            'name' => 'Staging WHM',
            'hostname' => 'staging-whm.example.test',
            'ip_address' => '203.0.113.44',
            'type' => 'cpanel',
            'username' => 'root',
            'api_token' => 'encrypted-staging-token',
            'max_accounts' => 100,
            'active_accounts' => 0,
            'status' => 'active',
        ]);

        $whm = Mockery::mock(WhmProvisioningService::class);
        $whm->shouldReceive('callWhmApi')
            ->once()
            ->andReturn([
                'metadata' => ['result' => 1, 'reason' => 'OK'],
                'data' => ['pkg' => [['name' => 'starter']]],
            ]);
        $this->app->instance(WhmProvisioningService::class, $whm);

        $this->artisan('deploy:launch-readiness --require-staging')
            ->expectsOutputToContain('[OK] Staging provider readiness command passed.')
            ->expectsOutputToContain('Staging launch evidence validation failed.')
            ->expectsOutputToContain('production-runtime (Production runtime confirmation): result must be Pass.')
            ->assertExitCode(1);
    }

    private function configureSafeLocalLaunchConfig(): void
    {
        config([
            'app.env' => 'production',
            'app.debug' => false,
            'app.url' => 'https://billing.example.com',
            'app.key' => 'base64:abcdefghijklmnopqrstuvwxyz1234567890ABCDE=',
            'session.encrypt' => true,
            'session.secure' => true,
            'session.http_only' => true,
            'session.same_site' => 'lax',
            'logging.default' => 'stack',
            'logging.channels.stack.channels' => ['single'],
            'logging.channels.single.level' => 'warning',
            'queue.default' => 'database',
            'queue.connections.database.queue' => 'deployment-probes',
            'backup.backup.password' => 'strong-backup-password',
            'backup.backup.encryption' => 'default',
            'security.headers.content_security_policy' => "default-src 'self'; script-src 'self'; object-src 'none';",
            'security.headers.content_security_policy_reviewed' => true,
            'services.registrar.default' => 'namecheap',
            'services.registrar.username' => null,
            'services.registrar.api_key' => null,
            'services.registrar.sandbox' => true,
            'services.stripe.secret' => null,
            'paypal.mode' => 'sandbox',
            'paypal.sandbox.client_id' => null,
            'paypal.sandbox.client_secret' => null,
            'services.jazzcash.sandbox' => true,
            'services.jazzcash.merchant_id' => null,
            'services.jazzcash.password' => null,
            'services.jazzcash.integrity_salt' => null,
        ]);
    }

    private function configureReadyStagingProviderConfig(): void
    {
        config([
            'services.registrar.default' => 'namecheap',
            'services.registrar.username' => 'namecheap-sandbox-user',
            'services.registrar.api_key' => 'namecheap-sandbox-key',
            'services.registrar.sandbox' => true,
            'services.stripe.secret' => 'sk_test_staging_secret',
            'paypal.mode' => 'sandbox',
            'paypal.sandbox.client_id' => 'paypal-sandbox-client',
            'paypal.sandbox.client_secret' => 'paypal-sandbox-secret',
            'services.jazzcash.sandbox' => true,
            'services.jazzcash.merchant_id' => 'jazzcash-sandbox-merchant',
            'services.jazzcash.password' => 'jazzcash-sandbox-password',
            'services.jazzcash.integrity_salt' => 'jazzcash-sandbox-salt',
        ]);
    }
}
