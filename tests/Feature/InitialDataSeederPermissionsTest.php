<?php

namespace Tests\Feature;

use App\Models\ClientService;
use App\Models\Domain;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\InitialDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class InitialDataSeederPermissionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_initial_data_seeder_creates_and_assigns_route_permissions(): void
    {
        $this->seed(InitialDataSeeder::class);

        $expectedPermissions = [
            'view_clients',
            'manage_clients',
            'view_invoices',
            'manage_invoices',
            'view_orders',
            'manage_orders',
            'view_domains',
            'manage_domains',
            'view_services',
            'manage_services',
            'manage_servers',
            'view_tickets',
            'reply_tickets',
            'manage_tickets',
            'manage_products',
            'view_reports',
            'manage settings',
            'view revenue',
        ];

        foreach ($expectedPermissions as $permission) {
            $this->assertDatabaseHas('permissions', [
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        $superAdminRole = Role::findByName('super-admin');
        $adminRole = Role::findByName('admin');
        $supportStaffRole = Role::findByName('support-staff');
        $clientRole = Role::findByName('client');

        $this->assertTrue($superAdminRole->hasAllPermissions($expectedPermissions));
        $this->assertTrue($adminRole->hasAllPermissions($expectedPermissions));
        $this->assertTrue($supportStaffRole->hasAllPermissions([
            'view_invoices',
            'view_domains',
            'view_services',
            'view_tickets',
            'reply_tickets',
        ]));
        $this->assertFalse($supportStaffRole->hasPermissionTo('manage_servers'));
        $this->assertFalse($supportStaffRole->hasPermissionTo('manage_invoices'));
        $this->assertFalse($supportStaffRole->hasPermissionTo('manage_domains'));
        $this->assertFalse($supportStaffRole->hasPermissionTo('manage_services'));
        $this->assertFalse($supportStaffRole->hasPermissionTo('view_reports'));
        $this->assertFalse($clientRole->hasPermissionTo('view_invoices'));

        $admin = User::where('email', 'admin@example.test')->firstOrFail();

        $this->assertTrue($admin->hasRole('super-admin'));
        $this->assertTrue($admin->can('manage settings'));
        $this->assertEqualsCanonicalizing($expectedPermissions, Permission::pluck('name')->all());
    }

    public function test_seeded_admin_can_access_permission_protected_api_route_but_client_cannot(): void
    {
        $this->seed(InitialDataSeeder::class);

        $admin = User::where('email', 'admin@example.test')->firstOrFail();

        Sanctum::actingAs($admin);

        $this->get('/api/admin/invoices')->assertOk();

        $client = User::factory()->create();
        $client->assignRole('client');

        Sanctum::actingAs($client);

        $this->get('/api/admin/invoices')->assertForbidden();
    }

    public function test_staff_role_permissions_gate_admin_web_workflows(): void
    {
        $this->seed(InitialDataSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $support = User::factory()->create();
        $support->assignRole('support-staff');

        $client = User::factory()->create();
        $client->assignRole('client');

        $product = Product::firstOrFail();
        $service = ClientService::create([
            'user_id' => $client->id,
            'product_id' => $product->id,
            'domain' => 'matrix-service.example.test',
            'status' => 'active',
            'billing_cycle' => 'monthly',
            'recurring_amount' => 9.99,
            'next_due_date' => now()->addMonth()->toDateString(),
        ]);

        $domain = Domain::create([
            'user_id' => $client->id,
            'domain_name' => 'matrix-domain.example',
            'registrar' => 'namecheap',
            'status' => 'active',
            'registration_date' => now()->subYear()->toDateString(),
            'expiry_date' => now()->addYear()->toDateString(),
            'auto_renew' => true,
            'recurring_amount' => 14.99,
        ]);

        $this->actingAs($admin);
        $this->get(route('admin.invoices.index'))->assertOk();
        $this->get(route('admin.domains.index'))->assertOk();
        $this->get(route('admin.services.show', $service))->assertOk();
        $this->get(route('admin.reports.index'))->assertOk();
        $this->get(route('admin.settings'))->assertOk();

        $this->actingAs($support);
        $this->get(route('admin.invoices.index'))->assertOk();
        $this->get(route('admin.domains.index'))->assertOk();
        $this->get(route('admin.services.show', $service))->assertOk();
        $this->get(route('admin.tickets.index'))->assertOk();

        $this->post(route('admin.invoices.bulk'), ['action' => 'mark_paid', 'invoice_ids' => [999]])
            ->assertForbidden();
        $this->post(route('admin.domains.renew', $domain))
            ->assertForbidden();
        $this->post(route('admin.services.suspend', $service))
            ->assertForbidden();
        $this->get(route('admin.reports.index'))
            ->assertForbidden();
        $this->get(route('admin.audits.index'))
            ->assertForbidden();
        $this->get(route('admin.settings'))
            ->assertForbidden();
    }
}
