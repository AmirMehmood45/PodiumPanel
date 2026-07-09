<?php

namespace Tests\Feature;

use App\Models\ClientService;
use App\Models\Product;
use App\Models\ProductPricing;
use App\Models\Server;
use App\Models\User;
use App\Services\WhmProvisioningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class WhmAccountImportRecurringAmountTest extends TestCase
{
    use RefreshDatabase;

    public function test_whm_import_uses_mapped_product_monthly_price_as_recurring_amount(): void
    {
        $admin = $this->createAdmin();
        $server = $this->createServer();
        $product = Product::create([
            'name' => 'Business Hosting',
            'type' => 'hosting',
            'description' => 'Business cPanel package.',
            'pricing_type' => 'recurring',
            'auto_setup' => 'payment',
            'is_active' => true,
            'whm_package' => 'business_pkg',
        ]);
        ProductPricing::create([
            'product_id' => $product->id,
            'currency_code' => 'USD',
            'monthly' => 29.95,
        ]);

        $this->mockWhmAccounts($server, [[
            'domain' => 'mapped.example.test',
            'user' => 'mappedacct',
            'email' => 'mapped@example.test',
            'plan' => 'business_pkg',
            'suspended' => 0,
        ]]);

        $this->actingAs($admin)
            ->from(route('admin.servers.index'))
            ->post(route('admin.servers.sync-accounts', $server))
            ->assertRedirect(route('admin.servers.index'))
            ->assertSessionHas('status', 'Sync complete. Imported: 1, Skipped: 0');

        $service = ClientService::firstOrFail();

        $this->assertSame($product->id, $service->product_id);
        $this->assertSame('monthly', $service->billing_cycle);
        $this->assertEquals('29.95', $service->recurring_amount);
        $this->assertSame(1, $server->fresh()->active_accounts);
    }

    public function test_whm_import_defaults_unknown_package_recurring_amount_to_zero(): void
    {
        $admin = $this->createAdmin();
        $server = $this->createServer();

        $this->mockWhmAccounts($server, [[
            'domain' => 'unknown.example.test',
            'user' => 'unknownacct',
            'email' => 'unknown@example.test',
            'plan' => 'unknown_pkg',
            'suspended' => 1,
        ]]);

        $this->actingAs($admin)
            ->from(route('admin.servers.index'))
            ->post(route('admin.servers.sync-accounts', $server))
            ->assertRedirect(route('admin.servers.index'))
            ->assertSessionHas('status', 'Sync complete. Imported: 1, Skipped: 0');

        $product = Product::where('whm_package', 'unknown_pkg')->firstOrFail();
        $service = ClientService::firstOrFail();

        $this->assertSame($product->id, $service->product_id);
        $this->assertSame('free', $product->pricing_type);
        $this->assertFalse((bool) $product->is_active);
        $this->assertSame('suspended', $service->status);
        $this->assertEquals('0.00', $service->recurring_amount);
        $this->assertSame(1, $server->fresh()->active_accounts);
    }

    private function createAdmin(): User
    {
        $admin = User::factory()->create();
        Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'client', 'guard_name' => 'web']);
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

    private function mockWhmAccounts(Server $server, array $accounts): void
    {
        $whm = Mockery::mock(WhmProvisioningService::class);
        $whm->shouldReceive('listAccounts')
            ->once()
            ->with(Mockery::on(fn (Server $value) => $value->id === $server->id))
            ->andReturn($accounts);

        $this->app->instance(WhmProvisioningService::class, $whm);
    }
}
