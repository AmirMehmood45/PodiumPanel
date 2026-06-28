<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Illuminate\Support\Facades\Hash;
use App\Models\Product;
use App\Models\ProductPricing;

class InitialDataSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Roles & Permissions
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'view_invoices',
            'manage_invoices',
            'manage_servers',
            'view_tickets',
            'reply_tickets',
            'manage_products',
            'manage settings',
            'view revenue',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        $superAdminRole = Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $adminRole = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $supportStaffRole = Role::firstOrCreate(['name' => 'support-staff', 'guard_name' => 'web']);
        $clientRole = Role::firstOrCreate(['name' => 'client', 'guard_name' => 'web']);

        $superAdminRole->syncPermissions($permissions);
        $adminRole->syncPermissions($permissions);
        $supportStaffRole->syncPermissions([
            'view_invoices',
            'view_tickets',
            'reply_tickets',
        ]);
        $clientRole->syncPermissions([]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // 2. Master Admin User
        $admin = User::firstOrCreate(
            ['email' => 'admin@admin.com'],
            [
                'name' => 'Master Admin',
                'password' => Hash::make('password123'),
            ]
        );
        $admin->assignRole($superAdminRole);

        // 3. Products & Pricing
        // Hosting Product
        $hosting = Product::firstOrCreate(
            ['name' => 'Premium Hosting'],
            [
                'type' => 'hosting',
                'description' => 'Fast NVMe SSD hosting with unlimited bandwidth.',
                'pricing_type' => 'recurring',
                'require_domain' => true,
                'auto_setup' => 'payment',
                'is_active' => true,
            ]
        );
        
        ProductPricing::firstOrCreate(
            ['product_id' => $hosting->id, 'currency_code' => 'USD'],
            [
                'setup_fee' => 0.00,
                'monthly' => 9.99,
                'annually' => 99.90,
            ]
        );

        // Domain Product
        $domain = Product::firstOrCreate(
            ['name' => '.COM Domain'],
            [
                'type' => 'domain',
                'description' => 'Top level domain registration.',
                'pricing_type' => 'recurring',
                'require_domain' => true,
                'auto_setup' => 'payment',
                'is_active' => true,
            ]
        );

        ProductPricing::firstOrCreate(
            ['product_id' => $domain->id, 'currency_code' => 'USD'],
            [
                'setup_fee' => 0.00,
                'annually' => 14.99,
            ]
        );
    }
}
