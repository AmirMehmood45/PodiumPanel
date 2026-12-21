<?php

namespace Tests\Feature;

use App\Models\Server;
use App\Services\WhmProvisioningService;
use App\Support\WhmTls;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WhmTlsVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_whm_tls_options_verify_with_system_ca_by_default(): void
    {
        config(['services.whm.ca_bundle' => null]);

        $this->assertSame(['verify' => true], WhmTls::httpOptions());
    }

    public function test_whm_tls_options_support_configured_ca_bundle(): void
    {
        config(['services.whm.ca_bundle' => '/etc/ssl/certs/custom-whm-ca.pem']);

        $this->assertSame(['verify' => '/etc/ssl/certs/custom-whm-ca.pem'], WhmTls::httpOptions());
    }

    public function test_whm_service_and_connection_command_do_not_disable_tls_verification(): void
    {
        foreach ([
            app_path('Services/WhmProvisioningService.php'),
            app_path('Console/Commands/TestWhmConnection.php'),
        ] as $path) {
            $this->assertStringNotContainsString('withoutVerifying', file_get_contents($path));
        }
    }

    public function test_whm_service_calls_api_with_configured_http_client(): void
    {
        Http::fake([
            'https://cpanel.example.test:2087/json-api/listaccts*' => Http::response([
                'metadata' => ['result' => 1],
                'data' => ['acct' => []],
            ]),
        ]);

        $server = Server::create([
            'name' => 'Production WHM',
            'hostname' => 'cpanel.example.test',
            'ip_address' => '203.0.113.10',
            'api_token' => Crypt::encryptString('real-token'),
            'username' => 'root',
            'status' => 'active',
        ]);

        $response = app(WhmProvisioningService::class)->callWhmApi($server, 'listaccts');

        $this->assertSame(1, $response['metadata']['result']);
        Http::assertSent(fn ($request) => str_starts_with(
            $request->url(),
            'https://cpanel.example.test:2087/json-api/listaccts'
        ));
    }

    public function test_whm_connection_command_uses_verified_http_client_path(): void
    {
        Http::fake([
            'https://cpanel.example.test:2087/json-api/listaccts*' => Http::response([
                'metadata' => ['result' => 1],
                'data' => ['acct' => [
                    ['user' => 'demo'],
                ]],
            ]),
        ]);

        Server::create([
            'name' => 'Production WHM',
            'hostname' => 'cpanel.example.test',
            'ip_address' => '203.0.113.11',
            'api_token' => Crypt::encryptString('real-token'),
            'username' => 'root',
            'status' => 'active',
        ]);

        $this->artisan('whm:test')
            ->assertExitCode(0);

        Http::assertSent(fn ($request) => str_starts_with(
            $request->url(),
            'https://cpanel.example.test:2087/json-api/listaccts'
        ));
    }
}
