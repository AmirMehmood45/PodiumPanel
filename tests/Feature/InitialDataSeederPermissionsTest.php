<?php

namespace Tests\Feature;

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
            'view_invoices',
            'manage_invoices',
            'manage_servers',
            'view_tickets',
            'reply_tickets',
            'manage_products',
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
            'view_tickets',
            'reply_tickets',
        ]));
        $this->assertFalse($supportStaffRole->hasPermissionTo('manage_servers'));
        $this->assertFalse($clientRole->hasPermissionTo('view_invoices'));

        $admin = User::where('email', 'admin@admin.com')->firstOrFail();

        $this->assertTrue($admin->hasRole('super-admin'));
        $this->assertTrue($admin->can('manage settings'));
        $this->assertEqualsCanonicalizing($expectedPermissions, Permission::pluck('name')->all());
    }

    public function test_seeded_admin_can_access_permission_protected_api_route_but_client_cannot(): void
    {
        $this->seed(InitialDataSeeder::class);

        $admin = User::where('email', 'admin@admin.com')->firstOrFail();

        Sanctum::actingAs($admin);

        $this->get('/api/admin/invoices')->assertOk();

        $client = User::factory()->create();
        $client->assignRole('client');

        Sanctum::actingAs($client);

        $this->get('/api/admin/invoices')->assertForbidden();
    }
}
