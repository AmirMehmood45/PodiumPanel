<?php

namespace Tests\Feature;

use App\Models\ClientService;
use App\Models\ModuleAction;
use App\Models\Product;
use App\Models\Server;
use App\Models\User;
use App\Services\ProvisioningService;
use App\Services\WhmProvisioningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Mockery;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminClientServiceLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_service_show_renders_lifecycle_action_forms(): void
    {
        [$admin, $service] = $this->createAdminAndService('pending');

        $this->actingAs($admin)
            ->get(route('admin.services.show', $service->id))
            ->assertOk()
            ->assertSee(route('admin.services.provision', $service->id), false)
            ->assertSee(route('admin.services.suspend', $service->id), false)
            ->assertSee(route('admin.services.unsuspend', $service->id), false)
            ->assertSee(route('admin.services.terminate', $service->id), false);
    }

    public function test_admin_can_provision_pending_service_after_successful_module_call(): void
    {
        [$admin, $service] = $this->createAdminAndService('pending');

        $provisioning = Mockery::mock(ProvisioningService::class);
        $provisioning->shouldReceive('provisionAccount')
            ->once()
            ->with(Mockery::on(fn (ClientService $value) => $value->id === $service->id))
            ->andReturnTrue();

        $this->app->instance(ProvisioningService::class, $provisioning);

        $this->actingAs($admin)
            ->from(route('admin.services.show', $service->id))
            ->post(route('admin.services.provision', $service->id))
            ->assertRedirect(route('admin.services.show', $service->id))
            ->assertSessionHas('status', 'Account provisioned successfully.');

        $this->assertSame('active', $service->fresh()->status);
        $this->assertLifecycleLog($admin, $service, 'provision', 'succeeded');
    }

    public function test_admin_can_suspend_active_service_after_successful_module_call(): void
    {
        [$admin, $service] = $this->createAdminAndService('active');

        $provisioning = Mockery::mock(ProvisioningService::class);
        $provisioning->shouldReceive('suspendAccount')
            ->once()
            ->with(
                Mockery::on(fn (ClientService $value) => $value->id === $service->id),
                'Manual admin suspension'
            )
            ->andReturnTrue();

        $this->app->instance(ProvisioningService::class, $provisioning);

        $this->actingAs($admin)
            ->from(route('admin.services.show', $service->id))
            ->post(route('admin.services.suspend', $service->id))
            ->assertRedirect(route('admin.services.show', $service->id))
            ->assertSessionHas('status', 'Account suspended successfully.');

        $this->assertSame('suspended', $service->fresh()->status);
        $this->assertLifecycleLog($admin, $service, 'suspend', 'succeeded');
    }

    public function test_admin_can_unsuspend_suspended_service_after_successful_module_call(): void
    {
        [$admin, $service] = $this->createAdminAndService('suspended');

        $provisioning = Mockery::mock(ProvisioningService::class);
        $provisioning->shouldReceive('unsuspendAccount')
            ->once()
            ->with(Mockery::on(fn (ClientService $value) => $value->id === $service->id))
            ->andReturnTrue();

        $this->app->instance(ProvisioningService::class, $provisioning);

        $this->actingAs($admin)
            ->from(route('admin.services.show', $service->id))
            ->post(route('admin.services.unsuspend', $service->id))
            ->assertRedirect(route('admin.services.show', $service->id))
            ->assertSessionHas('status', 'Account unsuspended successfully.');

        $this->assertSame('active', $service->fresh()->status);
        $this->assertLifecycleLog($admin, $service, 'unsuspend', 'succeeded');
    }

    public function test_admin_can_terminate_active_service_after_successful_module_call(): void
    {
        [$admin, $service] = $this->createAdminAndService('active');

        $provisioning = Mockery::mock(ProvisioningService::class);
        $provisioning->shouldReceive('terminateAccount')
            ->once()
            ->with(Mockery::on(fn (ClientService $value) => $value->id === $service->id))
            ->andReturnTrue();

        $this->app->instance(ProvisioningService::class, $provisioning);

        $this->actingAs($admin)
            ->from(route('admin.services.show', $service->id))
            ->post(route('admin.services.terminate', $service->id))
            ->assertRedirect(route('admin.services.show', $service->id))
            ->assertSessionHas('status', 'Account terminated successfully.');

        $this->assertSame('terminated', $service->fresh()->status);
        $this->assertLifecycleLog($admin, $service, 'terminate', 'succeeded');
    }

    public function test_service_status_is_not_changed_when_module_call_fails(): void
    {
        [$admin, $service] = $this->createAdminAndService('active');

        $provisioning = Mockery::mock(ProvisioningService::class);
        $provisioning->shouldReceive('suspendAccount')
            ->once()
            ->andReturnFalse();

        $this->app->instance(ProvisioningService::class, $provisioning);

        $this->actingAs($admin)
            ->from(route('admin.services.show', $service->id))
            ->post(route('admin.services.suspend', $service->id))
            ->assertRedirect(route('admin.services.show', $service->id))
            ->assertSessionHas('error', 'Suspension failed. Service status was not changed.');

        $this->assertSame('active', $service->fresh()->status);
        $this->assertLifecycleLog($admin, $service, 'suspend', 'failed');
        $this->assertDatabaseHas('module_actions', [
            'client_service_id' => $service->id,
            'user_id' => $admin->id,
            'action' => 'suspend',
            'status' => ModuleAction::STATUS_FAILED,
            'source' => 'admin',
            'last_error' => 'Provisioning adapter returned false',
        ]);

        $moduleAction = ModuleAction::query()->where('client_service_id', $service->id)->sole();

        $this->actingAs($admin)
            ->get(route('admin.services.show', $service->id))
            ->assertOk()
            ->assertSee('Module Actions Need Attention')
            ->assertSee(route('admin.module-actions.retry', $moduleAction), false);
    }

    public function test_admin_can_retry_failed_module_action_and_complete_service_transition(): void
    {
        [$admin, $service] = $this->createAdminAndService('active');

        $moduleAction = ModuleAction::create([
            'client_service_id' => $service->id,
            'user_id' => $admin->id,
            'action' => 'suspend',
            'status' => ModuleAction::STATUS_FAILED,
            'source' => 'admin',
            'last_error' => 'Provisioning adapter returned false',
            'payload' => ['reason' => 'Manual admin suspension'],
        ]);

        $provisioning = Mockery::mock(ProvisioningService::class);
        $provisioning->shouldReceive('suspendAccount')
            ->once()
            ->with(
                Mockery::on(fn (ClientService $value) => $value->id === $service->id),
                'Manual admin suspension'
            )
            ->andReturnTrue();

        $this->app->instance(ProvisioningService::class, $provisioning);

        $this->actingAs($admin)
            ->from(route('admin.services.show', $service->id))
            ->post(route('admin.module-actions.retry', $moduleAction))
            ->assertRedirect(route('admin.services.show', $service->id))
            ->assertSessionHas('status', 'Module action retried successfully.');

        $this->assertSame('suspended', $service->fresh()->status);
        $this->assertDatabaseHas('module_actions', [
            'id' => $moduleAction->id,
            'status' => ModuleAction::STATUS_COMPLETED,
            'last_error' => null,
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => "Retried module action suspend succeeded for Service #{$service->id}",
        ]);
    }

    public function test_admin_dashboard_counts_pending_module_actions(): void
    {
        [$admin, $service] = $this->createAdminAndService('active');
        Cache::flush();
        Role::firstOrCreate(['name' => 'client', 'guard_name' => 'web']);

        ModuleAction::create([
            'client_service_id' => $service->id,
            'action' => 'suspend',
            'status' => ModuleAction::STATUS_FAILED,
            'source' => 'daily-automation',
            'last_error' => 'Provisioning service returned false',
        ]);
        ModuleAction::create([
            'client_service_id' => $service->id,
            'action' => 'terminate',
            'status' => ModuleAction::STATUS_PROCESSING,
            'source' => 'daily-automation',
            'last_error' => 'Retry in progress',
        ]);
        ModuleAction::create([
            'client_service_id' => $service->id,
            'action' => 'provision',
            'status' => ModuleAction::STATUS_COMPLETED,
            'source' => 'payment-completion',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Pending Module Actions')
            ->assertSee('>2</div>', false);
    }

    public function test_invalid_lifecycle_status_does_not_call_module(): void
    {
        [$admin, $service] = $this->createAdminAndService('pending');

        $provisioning = Mockery::mock(ProvisioningService::class);
        $provisioning->shouldNotReceive('suspendAccount');
        $this->app->instance(ProvisioningService::class, $provisioning);

        $this->actingAs($admin)
            ->from(route('admin.services.show', $service->id))
            ->post(route('admin.services.suspend', $service->id))
            ->assertRedirect(route('admin.services.show', $service->id))
            ->assertSessionHas('error', 'Suspend is not allowed while the service is pending.');

        $this->assertSame('pending', $service->fresh()->status);
        $this->assertLifecycleLog($admin, $service, 'suspend', 'failed');
    }

    public function test_non_admin_user_cannot_run_lifecycle_action(): void
    {
        [, $service] = $this->createAdminAndService('active');
        $client = User::factory()->create();

        $this->actingAs($client)
            ->post(route('admin.services.suspend', $service->id))
            ->assertForbidden();
    }

    public function test_admin_service_sso_redirects_to_whm_session_url(): void
    {
        [$admin, $service] = $this->createAdminAndService('active');
        $this->attachServerAccount($service);

        $this->actingAs($admin)
            ->get(route('admin.services.sso', ['id' => $service->id, 'app' => 'webmaild']))
            ->assertRedirect('https://mockhost.local:2083/login');
    }

    public function test_admin_service_sso_requires_active_service_with_server_account(): void
    {
        [$admin, $service] = $this->createAdminAndService('pending');

        $whm = Mockery::mock(WhmProvisioningService::class);
        $whm->shouldNotReceive('getSsoUrl');
        $this->app->instance(WhmProvisioningService::class, $whm);

        $this->actingAs($admin)
            ->from(route('admin.services.show', $service->id))
            ->get(route('admin.services.sso', $service->id))
            ->assertRedirect(route('admin.services.show', $service->id))
            ->assertSessionHas('error', 'Cannot perform SSO. Service is not active or has no server assigned.');
    }

    public function test_admin_service_sso_reports_adapter_failure(): void
    {
        [$admin, $service] = $this->createAdminAndService('active');
        $this->attachServerAccount($service);

        $whm = Mockery::mock(WhmProvisioningService::class);
        $whm->shouldReceive('getSsoUrl')
            ->once()
            ->with(Mockery::on(fn (ClientService $value) => $value->id === $service->id), 'cpaneld')
            ->andReturnFalse();
        $this->app->instance(WhmProvisioningService::class, $whm);

        $this->actingAs($admin)
            ->from(route('admin.services.show', $service->id))
            ->get(route('admin.services.sso', $service->id))
            ->assertRedirect(route('admin.services.show', $service->id))
            ->assertSessionHas('error', 'Single Sign-On failed. Please contact support.');
    }

    public function test_non_admin_user_cannot_use_admin_service_sso(): void
    {
        [, $service] = $this->createAdminAndService('active');
        $this->attachServerAccount($service);
        $client = User::factory()->create();

        $this->actingAs($client)
            ->get(route('admin.services.sso', $service->id))
            ->assertForbidden();
    }

    private function createAdminAndService(string $status): array
    {
        $admin = User::factory()->create();
        Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $admin->assignRole('super-admin');

        $client = User::factory()->create();
        $product = Product::create([
            'name' => 'Starter Hosting',
            'type' => 'hosting',
            'description' => 'Starter plan',
        ]);

        $service = ClientService::create([
            'user_id' => $client->id,
            'product_id' => $product->id,
            'domain' => 'example.test',
            'status' => $status,
            'billing_cycle' => 'monthly',
            'recurring_amount' => 10,
            'next_due_date' => now()->addMonth()->toDateString(),
        ]);

        return [$admin, $service];
    }

    private function attachServerAccount(ClientService $service): void
    {
        $server = Server::create([
            'name' => 'Mock cPanel',
            'hostname' => 'mockhost.local',
            'ip_address' => '192.0.2.' . $service->id,
            'api_token' => 'unused-for-mockhost',
            'type' => 'cpanel',
            'username' => 'root',
            'max_accounts' => 100,
            'active_accounts' => 1,
            'status' => 'active',
        ]);

        $service->update([
            'server_id' => $server->id,
            'username' => 'acct' . $service->id,
        ]);
    }

    private function assertLifecycleLog(User $admin, ClientService $service, string $action, string $result): void
    {
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => "Admin service {$action} {$result} for Service #{$service->id}",
        ]);
    }
}
