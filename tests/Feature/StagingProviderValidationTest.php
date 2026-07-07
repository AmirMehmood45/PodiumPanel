<?php

namespace Tests\Feature;

use App\Models\Server;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

class StagingProviderValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_staging_provider_validation_reports_pending_credentials_without_faking_success(): void
    {
        $this->useMissingProviderConfig();

        $this->artisan('deploy:validate-staging-providers')
            ->expectsOutputToContain('[PENDING] WHM/cPanel')
            ->expectsOutputToContain('[PENDING] Registrar')
            ->expectsOutputToContain('[PENDING] Stripe')
            ->expectsOutputToContain('[PENDING] PayPal')
            ->expectsOutputToContain('[PENDING] JazzCash')
            ->expectsOutputToContain('Overall status: PENDING external credentials.')
            ->assertExitCode(0);

        $this->artisan('deploy:validate-staging-providers --require-credentials')
            ->expectsOutputToContain('Overall status: PENDING external credentials.')
            ->assertExitCode(1);
    }

    public function test_staging_provider_validation_accepts_configured_sandbox_credentials_without_write_checks(): void
    {
        $this->useConfiguredProviderConfig();

        Server::create([
            'name' => 'Staging WHM',
            'hostname' => 'staging-whm.example.test',
            'ip_address' => '203.0.113.44',
            'type' => 'cpanel',
            'username' => 'root',
            'api_token' => Crypt::encryptString('staging-token'),
            'max_accounts' => 100,
            'active_accounts' => 0,
            'status' => 'active',
        ]);

        $this->artisan('deploy:validate-staging-providers --require-credentials')
            ->expectsOutputToContain('[READY] WHM/cPanel')
            ->expectsOutputToContain('[READY] Registrar')
            ->expectsOutputToContain('[READY] Stripe')
            ->expectsOutputToContain('[READY] PayPal')
            ->expectsOutputToContain('[READY] JazzCash')
            ->expectsOutputToContain('Overall status: READY for external staging drills.')
            ->assertExitCode(0);
    }

    public function test_staging_provider_validation_accepts_whm_settings_without_server_row(): void
    {
        $this->useConfiguredProviderConfig();

        Setting::updateOrCreate(['key' => 'whm_host'], ['value' => 'https://staging-whm.example.test:2087']);
        Setting::updateOrCreate(['key' => 'whm_username'], ['value' => 'root']);
        Setting::updateOrCreate(['key' => 'whm_token'], ['value' => 'staging-token']);

        $this->artisan('deploy:validate-staging-providers --require-credentials')
            ->expectsOutputToContain('[READY] WHM/cPanel: Credentials configured for staging-whm.example.test.')
            ->expectsOutputToContain('Overall status: READY for external staging drills.')
            ->assertExitCode(0);
    }

    private function useMissingProviderConfig(): void
    {
        config([
            'services.stripe.secret' => null,
            'services.registrar.default' => 'namecheap',
            'services.registrar.username' => 'dummy_user',
            'services.registrar.api_key' => 'dummy_key',
            'services.registrar.sandbox' => true,
            'paypal.mode' => 'sandbox',
            'paypal.sandbox.client_id' => '',
            'paypal.sandbox.client_secret' => '',
            'services.jazzcash.merchant_id' => null,
            'services.jazzcash.password' => null,
            'services.jazzcash.integrity_salt' => null,
            'services.jazzcash.sandbox' => true,
        ]);
    }

    private function useConfiguredProviderConfig(): void
    {
        config([
            'services.stripe.secret' => 'sk_test_staging_secret',
            'services.registrar.default' => 'namecheap',
            'services.registrar.username' => 'namecheap-sandbox-user',
            'services.registrar.api_key' => 'namecheap-sandbox-key',
            'services.registrar.sandbox' => true,
            'paypal.mode' => 'sandbox',
            'paypal.sandbox.client_id' => 'paypal-sandbox-client',
            'paypal.sandbox.client_secret' => 'paypal-sandbox-secret',
            'services.jazzcash.merchant_id' => 'jazzcash-sandbox-merchant',
            'services.jazzcash.password' => 'jazzcash-sandbox-password',
            'services.jazzcash.integrity_salt' => 'jazzcash-sandbox-salt',
            'services.jazzcash.sandbox' => true,
        ]);
    }
}
