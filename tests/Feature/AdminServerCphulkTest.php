<?php

namespace Tests\Feature;

use App\Models\Server;
use App\Models\User;
use App\Services\WhmProvisioningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminServerCphulkTest extends TestCase
{
    use RefreshDatabase;

    #[\PHPUnit\Framework\Attributes\DataProvider('cphulkFailureActions')]
    public function test_server_level_cphulk_write_actions_report_whm_failure(
        string $action,
        array $payload,
        string $whmFunction,
        array $whmParams,
        string $expectedError
    ): void {
        $admin = $this->createAdmin();
        $server = $this->createServer();

        $whm = Mockery::mock(WhmProvisioningService::class);
        $whm->shouldReceive('callWhmApi')
            ->once()
            ->withArgs(function (Server $value, string $function, array $params = []) use ($server, $whmFunction, $whmParams): bool {
                return $value->id === $server->id
                    && $function === $whmFunction
                    && $params === $whmParams;
            })
            ->andReturn(['metadata' => ['result' => 0, 'reason' => 'Access denied']]);
        $this->app->instance(WhmProvisioningService::class, $whm);

        $this->actingAs($admin)
            ->from(route('admin.servers.cphulk', $server))
            ->post(route('admin.servers.cphulk.action', $server), array_merge(['action' => $action], $payload))
            ->assertRedirect(route('admin.servers.cphulk', $server))
            ->assertSessionHas('error', $expectedError)
            ->assertSessionMissing('status');
    }

    public function test_server_level_cphulk_write_action_reports_success_only_after_whm_success(): void
    {
        $admin = $this->createAdmin();
        $server = $this->createServer();

        $whm = Mockery::mock(WhmProvisioningService::class);
        $whm->shouldReceive('callWhmApi')
            ->once()
            ->with(
                Mockery::on(fn (Server $value): bool => $value->id === $server->id),
                'add_login_security_record',
                ['ip' => '203.0.113.10', 'record_type' => 'whitelist', 'comment' => 'Added by WHMCS Admin']
            )
            ->andReturn(['metadata' => ['result' => 1, 'reason' => 'OK']]);
        $this->app->instance(WhmProvisioningService::class, $whm);

        $this->actingAs($admin)
            ->from(route('admin.servers.cphulk', $server))
            ->post(route('admin.servers.cphulk.action', $server), [
                'action' => 'add_whitelist',
                'ip_address' => '203.0.113.10',
            ])
            ->assertRedirect(route('admin.servers.cphulk', $server))
            ->assertSessionHas('status', 'IP 203.0.113.10 added to Whitelist.')
            ->assertSessionMissing('error');
    }

    public static function cphulkFailureActions(): array
    {
        return [
            'flush' => [
                'flush',
                [],
                'flush_cphulk_login_history',
                [],
                'Failed to flush cPHulk login history. WHM response: Access denied',
            ],
            'add whitelist' => [
                'add_whitelist',
                ['ip_address' => '203.0.113.10'],
                'add_login_security_record',
                ['ip' => '203.0.113.10', 'record_type' => 'whitelist', 'comment' => 'Added by WHMCS Admin'],
                'Failed to add IP 203.0.113.10 to Whitelist. WHM response: Access denied',
            ],
            'add blacklist' => [
                'add_blacklist',
                ['ip_address' => '203.0.113.10'],
                'add_login_security_record',
                ['ip' => '203.0.113.10', 'record_type' => 'blacklist', 'comment' => 'Added by WHMCS Admin'],
                'Failed to add IP 203.0.113.10 to Blacklist. WHM response: Access denied',
            ],
            'delete' => [
                'delete',
                ['ip_address' => '203.0.113.10', 'list_name' => 'white'],
                'delete_login_security_record',
                ['ip' => '203.0.113.10', 'list_name' => 'white'],
                'Failed to remove IP 203.0.113.10 from white list. WHM response: Access denied',
            ],
        ];
    }

    private function createAdmin(): User
    {
        $admin = User::factory()->create();
        Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $admin->assignRole('super-admin');

        return $admin;
    }

    private function createServer(): Server
    {
        return Server::create([
            'name' => 'Production WHM',
            'hostname' => 'cpanel.example.test',
            'ip_address' => '203.0.113.20',
            'api_token' => 'encrypted-token',
            'type' => 'cpanel',
            'username' => 'root',
            'max_accounts' => 100,
            'status' => 'active',
        ]);
    }
}
