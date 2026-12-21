<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Illuminate\Support\Facades\Hash;
use App\Models\EmailTemplate;
use App\Models\Product;
use App\Models\ProductPricing;

class InitialDataSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Roles & Permissions
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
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
            'view_domains',
            'view_services',
            'view_tickets',
            'reply_tickets',
        ]);
        $clientRole->syncPermissions([]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // 2. Initial administrator. Production/local installs must opt in
        // with explicit credentials; only the test environment uses fixture
        // values so feature tests remain deterministic.
        $adminEmail = app()->environment('testing')
            ? env('TEST_ADMIN_EMAIL', 'admin@example.test')
            : env('INITIAL_ADMIN_EMAIL');
        $adminPassword = app()->environment('testing')
            ? env('TEST_ADMIN_PASSWORD', 'test-' . substr(hash('sha256', (string) config('app.key')), 0, 24))
            : env('INITIAL_ADMIN_PASSWORD');

        if (filled($adminEmail) && filled($adminPassword)) {
            $admin = User::firstOrCreate(
                ['email' => $adminEmail],
                [
                    'name' => env('INITIAL_ADMIN_NAME', 'PodiumPanel Administrator'),
                    'password' => Hash::make($adminPassword),
                ]
            );
            $admin->assignRole($superAdminRole);
        }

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

        $this->seedEmailTemplates();
    }

    private function seedEmailTemplates(): void
    {
        foreach ($this->emailTemplates() as $template) {
            EmailTemplate::firstOrCreate(
                ['name' => $template['name']],
                [
                    'subject' => $template['subject'],
                    'body' => $template['body'],
                    'description' => $template['description'],
                ]
            );
        }
    }

    private function emailTemplates(): array
    {
        return [
            [
                'name' => 'invoice_generated',
                'subject' => 'Invoice {{ invoice.number }} is ready',
                'body' => "Hello {{ client.name }},\n\nInvoice {{ invoice.number }} for {{ invoice.currency }} {{ invoice.total }} has been generated and is due on {{ invoice.due_date }}.\n\nPlease log in to your client area to review and pay it.",
                'description' => 'Sent when an invoice is generated for a client.',
            ],
            [
                'name' => 'domain_expiry_alert',
                'subject' => 'Domain {{ domain.name }} expires in {{ domain.days }} days',
                'body' => "Hello {{ client.name }},\n\nYour domain {{ domain.name }} expires on {{ domain.expiry_date }}.\n\nPlease review renewal settings and any open invoices in your client area.",
                'description' => 'Sent before a domain reaches its expiry date.',
            ],
            [
                'name' => 'ticket_reply',
                'subject' => 'Ticket #{{ ticket.id }} has a new reply',
                'body' => "Hello {{ client.name }},\n\nYour ticket \"{{ ticket.subject }}\" has been updated. Current status: {{ ticket.status }}.\n\nReply:\n{{ reply.message }}\n\nPlease log in to your client area to continue the conversation.",
                'description' => 'Sent when staff reply to a client support ticket.',
            ],
            [
                'name' => 'service_suspended',
                'subject' => 'Service #{{ service.id }} has been suspended',
                'body' => "Hello {{ client.name }},\n\nYour {{ service.product }} service {{ service.domain }} has been suspended.\n\nPlease review any overdue invoices in your client area to restore service. Contact support if you need help.",
                'description' => 'Sent when a client service is suspended.',
            ],
        ];
    }
}
