<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\ClientService;
use App\Models\Cancellation;
use App\Models\Currency;
use App\Models\Domain;
use App\Models\IpAccess;
use App\Models\KnowledgebaseArticle;
use App\Models\Product;
use App\Models\ProductPricing;
use App\Models\Server;
use App\Models\Ticket;
use App\Models\TldPricing;
use App\Models\UptimeMonitor;
use App\Models\User;
use App\Services\WhmProvisioningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Mockery;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProductionRoutePlaceholderTest extends TestCase
{
    use RefreshDatabase;

    public function test_unsupported_placeholder_web_routes_are_not_published(): void
    {
        foreach ([
            'admin.products.show',
            'admin.servers.show',
            'admin.tickets.create',
            'admin.tickets.store',
            'admin.tickets.edit',
            'admin.tickets.update',
            'admin.tickets.destroy',
            'admin.knowledgebase.show',
            'client.domains.create',
            'client.domains.edit',
            'client.domains.update',
            'client.domains.destroy',
        ] as $routeName) {
            $this->assertFalse(Route::has($routeName), "Route [{$routeName}] should not be published.");
        }
    }

    public function test_unsupported_service_upgrade_api_route_is_not_published(): void
    {
        $hasUpgradeRoute = collect(Route::getRoutes())->contains(function ($route): bool {
            return in_array('POST', $route->methods(), true)
                && $route->uri() === 'api/client/services/{id}/upgrade';
        });

        $this->assertFalse($hasUpgradeRoute);
    }

    public function test_client_invoice_download_returns_pdf_for_owner(): void
    {
        $client = User::factory()->create();
        $invoice = Invoice::create([
            'user_id' => $client->id,
            'status' => 'unpaid',
            'subtotal' => 25,
            'tax' => 0,
            'total' => 25,
            'currency' => 'USD',
            'due_date' => now()->addWeek()->toDateString(),
        ]);

        $this->actingAs($client)
            ->get(route('client.invoices.download', $invoice))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_client_invoice_index_bulk_selection_uses_compiled_hooks(): void
    {
        $client = User::factory()->create();
        $invoice = Invoice::create([
            'user_id' => $client->id,
            'invoice_number' => 'INV-CLIENT-001',
            'status' => 'unpaid',
            'subtotal' => 25,
            'tax' => 0,
            'total' => 25,
            'currency' => 'USD',
            'due_date' => now()->addWeek()->toDateString(),
        ]);

        $this->actingAs($client)
            ->get(route('client.invoices.index'))
            ->assertOk()
            ->assertSee(route('client.invoices.bulk-confirm'), false)
            ->assertSee(route('client.invoices.show', $invoice), false)
            ->assertSee(route('client.invoices.print', $invoice), false)
            ->assertSee('data-bulk-selection', false)
            ->assertSee('data-selection-checkboxes=".invoice-checkbox"', false)
            ->assertSee('data-selection-bar="#bulkActionsBar"', false)
            ->assertSee('data-selection-count="#selectedCount"', false)
            ->assertSee('data-check-all-target=".invoice-checkbox"', false)
            ->assertSee('data-selection-checkbox', false)
            ->assertDontSee('selectAll.addEventListener', false)
            ->assertDontSee('document.addEventListener(\'DOMContentLoaded\'', false)
            ->assertDontSee('onclick=', false)
            ->assertDontSee('onsubmit=', false)
            ->assertDontSee('href="#"', false);
    }

    public function test_client_invoice_print_uses_compiled_print_hook(): void
    {
        $client = User::factory()->create();
        $invoice = Invoice::create([
            'user_id' => $client->id,
            'invoice_number' => 'INV-PRINT-001',
            'status' => 'unpaid',
            'subtotal' => 25,
            'tax' => 0,
            'total' => 25,
            'currency' => 'USD',
            'due_date' => now()->addWeek()->toDateString(),
        ]);

        $this->actingAs($client)
            ->get(route('client.invoices.print', $invoice))
            ->assertOk()
            ->assertSee('data-print-on-load', false)
            ->assertSee('/build/assets/app-', false)
            ->assertDontSee('onload=', false)
            ->assertDontSee('window.print()', false)
            ->assertDontSee('<script>', false)
            ->assertDontSee('javascript:', false);
    }

    public function test_payment_redirect_uses_compiled_submit_on_load_hook(): void
    {
        $this->view('client.payment.redirect', [
            'gateway' => 'JazzCash',
            'url' => 'https://payments.example.test/checkout',
            'inputs' => [
                'pp_Amount' => '2500',
                'pp_BillReference' => 'INV42',
            ],
        ])
            ->assertSee('data-submit-on-load', false)
            ->assertSee('/build/assets/app-', false)
            ->assertSee('action="https://payments.example.test/checkout"', false)
            ->assertDontSee('onload=', false)
            ->assertDontSee('document.getElementById', false)
            ->assertDontSee('<script>', false)
            ->assertDontSee('javascript:', false);
    }

    public function test_client_dashboard_primary_actions_resolve_to_real_routes(): void
    {
        $client = User::factory()->create();

        $this->actingAs($client)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('client.services.index'), false)
            ->assertSee(route('client.funds.index'), false)
            ->assertDontSee('href="#"', false);
    }

    public function test_admin_dashboard_uses_compiled_chart_and_ticket_links(): void
    {
        Cache::flush();

        $admin = User::factory()->create();
        Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'client', 'guard_name' => 'web']);
        $admin->assignRole('super-admin');

        $ticket = Ticket::create([
            'user_id' => User::factory()->create()->id,
            'department' => 'support',
            'subject' => 'Dashboard ticket link',
            'status' => 'open',
            'priority' => 'medium',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee(route('admin.tickets.show', $ticket), false)
            ->assertSee('data-dashboard-revenue-chart', false)
            ->assertSee('data-chart=', false)
            ->assertDontSee('cdn.jsdelivr.net/npm/chart.js', false)
            ->assertDontSee('new Chart(', false)
            ->assertDontSee('window.location=', false)
            ->assertDontSee('onclick=', false)
            ->assertDontSee('href="#"', false);
    }

    public function test_client_affiliate_referral_copy_uses_compiled_hook(): void
    {
        $client = User::factory()->create([
            'referral_code' => 'AFFILIATE42',
        ]);

        $this->actingAs($client)
            ->get(route('client.affiliates.index'))
            ->assertOk()
            ->assertSee(route('register', ['ref' => 'AFFILIATE42']), false)
            ->assertSee('data-copy-target="#referralLinkInput"', false)
            ->assertSee('data-copy-success-target="#copySuccess"', false)
            ->assertDontSee('function copyReferralLink', false)
            ->assertDontSee('copyReferralLink()', false)
            ->assertDontSee('onclick=', false)
            ->assertDontSee('href="#"', false);
    }

    public function test_shared_app_layout_currency_selector_uses_compiled_submit_hook(): void
    {
        Currency::create([
            'code' => 'USD',
            'prefix' => '$',
            'rate' => 1,
            'is_default' => true,
        ]);
        Currency::create([
            'code' => 'PKR',
            'prefix' => 'Rs ',
            'rate' => 280,
            'is_default' => false,
        ]);

        $client = User::factory()->create();

        $this->actingAs($client)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('currency.switch'), false)
            ->assertSee('name="currency_code"', false)
            ->assertSee('data-submit-on-change', false)
            ->assertSee('data-mobile-sidebar', false)
            ->assertSee('data-mobile-sidebar-open', false)
            ->assertSee('data-mobile-sidebar-close', false)
            ->assertSee('data-mobile-sidebar-panel', false)
            ->assertDontSee('mobileMenuOpen', false)
            ->assertDontSee('@click=', false)
            ->assertDontSee('onchange=', false);
    }

    public function test_client_sub_account_removal_uses_compiled_confirm_hook(): void
    {
        $client = User::factory()->create();
        $subAccount = User::factory()->create([
            'parent_id' => $client->id,
        ]);

        $this->actingAs($client)
            ->get(route('client.sub-accounts.index'))
            ->assertOk()
            ->assertSee(route('client.sub-accounts.store'), false)
            ->assertSee(route('client.sub-accounts.destroy', $subAccount), false)
            ->assertSee('data-modal-open="#invite-member-modal"', false)
            ->assertSee('id="invite-member-modal"', false)
            ->assertSee('data-modal', false)
            ->assertSee('data-modal-close', false)
            ->assertSee('data-confirm="Are you sure you want to remove this team member?"', false)
            ->assertDontSee('showCreateModal', false)
            ->assertDontSee('x-show=', false)
            ->assertDontSee('x-data=', false)
            ->assertDontSee('@click=', false)
            ->assertDontSee('onclick=', false)
            ->assertDontSee('onsubmit=', false)
            ->assertDontSee('href="#"', false);
    }

    public function test_client_api_token_revocation_uses_compiled_confirm_hook(): void
    {
        $client = User::factory()->create();
        $token = $client->createToken('Deploy Bot')->accessToken;

        $this->actingAs($client)
            ->get(route('client.api-tokens.index'))
            ->assertOk()
            ->assertSee(route('client.api-tokens.store'), false)
            ->assertSee(route('client.api-tokens.destroy', $token->id), false)
            ->assertSee('data-confirm="Are you sure you want to revoke this API token? Any applications using it will immediately lose access."', false)
            ->assertDontSee('onclick=', false)
            ->assertDontSee('onsubmit=', false)
            ->assertDontSee('href="#"', false);
    }

    public function test_legacy_navigation_logout_uses_post_submit_buttons(): void
    {
        $client = User::factory()->create();

        $this->actingAs($client)
            ->view('layouts.navigation')
            ->assertSee('data-legacy-navigation', false)
            ->assertSee('data-dropdown', false)
            ->assertSee('data-dropdown-toggle', false)
            ->assertSee('data-dropdown-menu', false)
            ->assertSee('data-navigation-toggle', false)
            ->assertSee('data-navigation-menu', false)
            ->assertSee('data-navigation-open-icon', false)
            ->assertSee('data-navigation-close-icon', false)
            ->assertSee('action="'.route('logout').'"', false)
            ->assertSee('type="submit"', false)
            ->assertDontSee('x-data=', false)
            ->assertDontSee('x-show=', false)
            ->assertDontSee('@click=', false)
            ->assertDontSee(':class=', false)
            ->assertDontSee('onclick=', false)
            ->assertDontSee('event.preventDefault()', false)
            ->assertDontSee('this.closest(\'form\').submit()', false);
    }

    public function test_client_service_shortcuts_resolve_to_real_routes(): void
    {
        $client = User::factory()->create();
        Role::firstOrCreate(['name' => 'client', 'guard_name' => 'web']);
        $client->assignRole('client');
        $product = Product::create([
            'name' => 'Starter Hosting',
            'type' => 'hosting',
            'description' => 'Starter plan',
            'pricing_type' => 'recurring',
            'require_domain' => true,
            'auto_setup' => 'payment',
            'is_active' => true,
        ]);
        $service = ClientService::create([
            'user_id' => $client->id,
            'product_id' => $product->id,
            'domain' => 'example.test',
            'status' => 'active',
            'billing_cycle' => 'monthly',
            'recurring_amount' => 10,
            'next_due_date' => now()->addMonth()->toDateString(),
            'username' => 'example',
        ]);
        $domain = Domain::create([
            'user_id' => $client->id,
            'domain_name' => 'example.test',
            'status' => 'active',
            'registration_date' => now()->subMonth()->toDateString(),
            'expiry_date' => now()->addYear()->toDateString(),
            'auto_renew' => true,
            'nameservers' => ['ns1.example.test', 'ns2.example.test'],
            'recurring_amount' => 12,
        ]);
        $monitor = UptimeMonitor::create([
            'client_service_id' => $service->id,
            'url' => 'https://example.test',
            'status' => 'up',
        ]);

        $this->actingAs($client)
            ->get(route('client.services.show', $service->id))
            ->assertOk()
            ->assertSee(route('client.services.sso', ['id' => $service->id, 'app' => 'cpaneld']), false)
            ->assertSee(route('client.domains.dns', $domain), false)
            ->assertSee(route('client.services.cphulk', $service->id), false)
            ->assertSee(route('client.services.uptime.destroy', [$service->id, $monitor->id]), false)
            ->assertSee('data-toggle-target="#cancellation-form-wrapper"', false)
            ->assertSee('data-confirm="Delete this monitor?"', false)
            ->assertSee('data-confirm="Are you absolutely sure you want to submit this cancellation request?"', false)
            ->assertDontSee('onclick=', false)
            ->assertDontSee('onsubmit=', false)
            ->assertDontSee('href="#"', false);
    }

    public function test_admin_service_shortcuts_resolve_to_real_routes(): void
    {
        $admin = User::factory()->create();
        Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $admin->assignRole('super-admin');

        $client = User::factory()->create();
        Role::firstOrCreate(['name' => 'client', 'guard_name' => 'web']);
        $client->assignRole('client');
        $product = Product::create([
            'name' => 'Starter Hosting',
            'type' => 'hosting',
            'description' => 'Starter plan',
            'pricing_type' => 'recurring',
            'require_domain' => true,
            'auto_setup' => 'payment',
            'is_active' => true,
        ]);
        $service = ClientService::create([
            'user_id' => $client->id,
            'product_id' => $product->id,
            'domain' => 'admin-service.test',
            'status' => 'active',
            'billing_cycle' => 'monthly',
            'recurring_amount' => 10,
            'next_due_date' => now()->addMonth()->toDateString(),
            'username' => 'adminsvc',
        ]);
        $domain = Domain::create([
            'user_id' => $client->id,
            'domain_name' => 'admin-service.test',
            'status' => 'active',
            'registration_date' => now()->subMonth()->toDateString(),
            'expiry_date' => now()->addYear()->toDateString(),
            'auto_renew' => true,
            'nameservers' => ['ns1.admin-service.test', 'ns2.admin-service.test'],
            'recurring_amount' => 12,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.services.show', $service->id))
            ->assertOk()
            ->assertSee(route('admin.services.sso', ['id' => $service->id, 'app' => 'cpaneld']), false)
            ->assertSee(route('admin.domains.show', $domain), false)
            ->assertSee(route('admin.clients.cphulk', $client), false)
            ->assertSee('data-confirm="Terminate this hosting account?"', false)
            ->assertDontSee('onclick=', false)
            ->assertDontSee('onsubmit=', false)
            ->assertDontSee('href="#"', false);
    }

    public function test_admin_invoice_index_actions_resolve_to_real_routes(): void
    {
        $admin = User::factory()->create();
        Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $admin->assignRole('super-admin');

        $invoice = Invoice::create([
            'user_id' => User::factory()->create()->id,
            'invoice_number' => 'INV-TEST-001',
            'status' => 'unpaid',
            'subtotal' => 25,
            'tax' => 0,
            'total' => 25,
            'currency' => 'USD',
            'due_date' => now()->addWeek()->toDateString(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.invoices.index'))
            ->assertOk()
            ->assertSee(route('admin.invoices.pdf', $invoice), false)
            ->assertSee(route('admin.invoices.show', $invoice), false)
            ->assertSee('data-confirm="Are you sure you want to perform this bulk action?"', false)
            ->assertSee('data-check-all-target=".bulk-checkbox"', false)
            ->assertDontSee('document.getElementById(\'select-all\')', false)
            ->assertDontSee('onclick=', false)
            ->assertDontSee('onsubmit=', false)
            ->assertDontSee('href="#"', false);
    }

    public function test_admin_invoice_show_and_settings_use_compiled_hooks(): void
    {
        $admin = User::factory()->create();
        Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'manage settings', 'guard_name' => 'web']);
        $admin->assignRole('super-admin');
        $admin->givePermissionTo('manage settings');

        $invoice = Invoice::create([
            'user_id' => User::factory()->create()->id,
            'invoice_number' => 'INV-SHOW-001',
            'status' => 'unpaid',
            'subtotal' => 25,
            'tax' => 0,
            'total' => 25,
            'currency' => 'USD',
            'due_date' => now()->addWeek()->toDateString(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.invoices.show', $invoice))
            ->assertOk()
            ->assertSee(route('admin.invoices.pdf', $invoice), false)
            ->assertSee('data-print-page', false)
            ->assertSee(route('admin.invoices.payments.store', $invoice), false)
            ->assertSee('name="amount"', false)
            ->assertSee('name="gateway"', false)
            ->assertSee('name="transaction_id"', false)
            ->assertDontSee('action="#"', false)
            ->assertDontSee('window.print()', false)
            ->assertDontSee('window.addEventListener(\'load\'', false)
            ->assertDontSee('onclick=', false);

        $this->actingAs($admin)
            ->get(route('admin.invoices.show', $invoice).'?print=1')
            ->assertOk()
            ->assertSee('data-print-on-load', false)
            ->assertDontSee('window.addEventListener(\'load\'', false);

        $this->actingAs($admin)
            ->get(route('admin.settings'))
            ->assertOk()
            ->assertSee('id="brandColorPicker"', false)
            ->assertSee('data-sync-value-target="#brandColorText"', false)
            ->assertSee('id="brandColorText"', false)
            ->assertSee('data-sync-value-target="#brandColorPicker"', false)
            ->assertDontSee('onchange=', false)
            ->assertDontSee('onkeyup=', false)
            ->assertDontSee('onclick=', false);
    }

    public function test_admin_client_index_bulk_actions_use_compiled_hooks(): void
    {
        $admin = User::factory()->create();
        Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $admin->assignRole('super-admin');

        $clientRole = Role::firstOrCreate(['name' => 'client', 'guard_name' => 'web']);
        $client = User::factory()->create([
            'company' => 'Example Co',
            'status' => 'active',
        ]);
        $client->assignRole($clientRole);

        $this->actingAs($admin)
            ->get(route('admin.clients.index'))
            ->assertOk()
            ->assertSee(route('admin.clients.bulk'), false)
            ->assertSee(route('admin.clients.export'), false)
            ->assertSee(route('admin.clients.create'), false)
            ->assertSee(route('admin.clients.show', $client), false)
            ->assertSee(route('admin.clients.edit', $client), false)
            ->assertSee('data-confirm="Deactivate the selected clients?"', false)
            ->assertSee('data-check-all-target=".bulk-checkbox"', false)
            ->assertDontSee('document.getElementById(\'select-all\')', false)
            ->assertDontSee('onclick=', false)
            ->assertDontSee('onsubmit=', false)
            ->assertDontSee('href="#"', false);
    }

    public function test_admin_product_index_delete_uses_compiled_confirm_hook(): void
    {
        $admin = User::factory()->create();
        Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $admin->assignRole('super-admin');

        $product = Product::create([
            'name' => 'Starter Hosting',
            'type' => 'hosting',
            'description' => 'Starter plan',
            'pricing_type' => 'free',
            'require_domain' => true,
            'auto_setup' => 'payment',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee(route('admin.products.create'), false)
            ->assertSee(route('admin.products.edit', $product), false)
            ->assertSee(route('admin.products.destroy', $product), false)
            ->assertSee('data-confirm="Are you sure you want to delete this product?"', false)
            ->assertDontSee('onclick=', false)
            ->assertDontSee('onsubmit=', false)
            ->assertDontSee('href="#"', false);
    }

    public function test_admin_product_pricing_forms_use_compiled_visibility_hooks(): void
    {
        $admin = User::factory()->create();
        Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $admin->assignRole('super-admin');

        Currency::create([
            'code' => 'USD',
            'prefix' => '$',
            'rate' => 1,
            'is_default' => true,
        ]);

        $product = Product::create([
            'name' => 'Starter Hosting',
            'type' => 'hosting',
            'description' => 'Starter plan',
            'pricing_type' => 'recurring',
            'require_domain' => true,
            'auto_setup' => 'payment',
            'is_active' => true,
        ]);
        ProductPricing::create([
            'product_id' => $product->id,
            'currency_code' => 'USD',
            'setup_fee' => 0,
            'monthly' => 10,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.products.create'))
            ->assertOk()
            ->assertSee(route('admin.products.store'), false)
            ->assertSee('data-pricing-config', false)
            ->assertSee('data-pricing-type', false)
            ->assertSee('data-pricing-visible="paid"', false)
            ->assertSee('data-pricing-visible="recurring"', false)
            ->assertSee('data-pricing-visible="one-time"', false)
            ->assertDontSee('x-data=', false)
            ->assertDontSee('x-show=', false)
            ->assertDontSee('x-model=', false)
            ->assertDontSee('@click=', false)
            ->assertDontSee('onclick=', false)
            ->assertDontSee('onsubmit=', false)
            ->assertDontSee('href="#"', false);

        $this->actingAs($admin)
            ->get(route('admin.products.edit', $product))
            ->assertOk()
            ->assertSee(route('admin.products.update', $product), false)
            ->assertSee('data-pricing-config', false)
            ->assertSee('data-pricing-type', false)
            ->assertSee('data-pricing-visible="paid"', false)
            ->assertSee('data-pricing-visible="recurring"', false)
            ->assertSee('data-pricing-visible="one-time"', false)
            ->assertDontSee('x-data=', false)
            ->assertDontSee('x-show=', false)
            ->assertDontSee('x-model=', false)
            ->assertDontSee('@click=', false)
            ->assertDontSee('onclick=', false)
            ->assertDontSee('onsubmit=', false)
            ->assertDontSee('href="#"', false);
    }

    public function test_admin_tld_pricing_delete_uses_compiled_confirm_hook(): void
    {
        $admin = User::factory()->create();
        Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $admin->assignRole('super-admin');

        $tld = TldPricing::create([
            'extension' => '.com',
            'register_price' => 9.99,
            'renew_price' => 12.99,
            'transfer_price' => 9.99,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.tld-pricing.index'))
            ->assertOk()
            ->assertSee(route('admin.tld-pricing.store'), false)
            ->assertSee(route('admin.tld-pricing.update', $tld), false)
            ->assertSee(route('admin.tld-pricing.destroy', $tld), false)
            ->assertSee('data-confirm="Are you sure you want to remove this TLD from the pricing matrix?"', false)
            ->assertDontSee('onclick=', false)
            ->assertDontSee('onsubmit=', false)
            ->assertDontSee('href="#"', false);
    }

    public function test_admin_server_index_actions_use_compiled_confirm_hook(): void
    {
        $admin = User::factory()->create();
        Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $admin->assignRole('super-admin');

        $server = Server::create([
            'name' => 'Primary WHM',
            'hostname' => 'whm.example.test',
            'ip_address' => '192.0.2.10',
            'type' => 'cpanel',
            'username' => 'root',
            'api_token' => 'encrypted-token',
            'max_accounts' => 100,
            'active_accounts' => 0,
            'status' => 'active',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.servers.index'))
            ->assertOk()
            ->assertSee(route('admin.servers.create'), false)
            ->assertSee(route('admin.servers.sync-accounts', $server), false)
            ->assertSee(route('admin.servers.cphulk', $server), false)
            ->assertSee(route('admin.servers.edit', $server), false)
            ->assertSee(route('admin.servers.destroy', $server), false)
            ->assertSee('data-confirm="Syncing accounts will import any existing WHM accounts into the billing system. This might take a few moments. Continue?"', false)
            ->assertSee('data-confirm="Are you sure you want to delete this server?"', false)
            ->assertDontSee('onclick=', false)
            ->assertDontSee('onsubmit=', false)
            ->assertDontSee('href="#"', false);
    }

    public function test_cphulk_management_pages_use_compiled_confirm_hooks(): void
    {
        $admin = User::factory()->create();
        Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $admin->assignRole('super-admin');

        $client = User::factory()->create();
        Role::firstOrCreate(['name' => 'client', 'guard_name' => 'web']);
        $client->assignRole('client');
        $product = Product::create([
            'name' => 'Starter Hosting',
            'type' => 'hosting',
            'description' => 'Starter plan',
            'pricing_type' => 'recurring',
            'require_domain' => true,
            'auto_setup' => 'payment',
            'is_active' => true,
        ]);
        $server = Server::create([
            'name' => 'Primary WHM',
            'hostname' => 'whm.example.test',
            'ip_address' => '192.0.2.10',
            'type' => 'cpanel',
            'username' => 'root',
            'api_token' => 'encrypted-token',
            'max_accounts' => 100,
            'active_accounts' => 0,
            'status' => 'active',
        ]);
        $service = ClientService::create([
            'user_id' => $client->id,
            'product_id' => $product->id,
            'server_id' => $server->id,
            'domain' => 'cphulk-client.test',
            'status' => 'active',
            'billing_cycle' => 'monthly',
            'recurring_amount' => 10,
            'next_due_date' => now()->addMonth()->toDateString(),
        ]);

        $lists = [
            'whitelist' => [['IP' => '203.0.113.10', 'LOGINTIME' => '2026-07-03 01:00:00']],
            'blacklist' => [['IP' => '198.51.100.25', 'LOGINTIME' => '2026-07-03 01:00:00']],
        ];

        $this->actingAs($client)
            ->view('client.services.cphulk', array_merge([
                'service' => $service->load(['server', 'product']),
                'clientIp' => '203.0.113.10',
            ], $lists))
            ->assertSee(route('client.services.cphulk.action', $service), false)
            ->assertSee('data-confirm="Remove 203.0.113.10 from whitelist?"', false)
            ->assertSee('data-confirm="Remove 198.51.100.25 from blacklist?"', false)
            ->assertDontSee('onclick=', false)
            ->assertDontSee('onsubmit=', false)
            ->assertDontSee('href="#"', false);

        $clientWhm = Mockery::mock(WhmProvisioningService::class);
        $clientWhm->shouldReceive('getCphulkLists')
            ->once()
            ->with(Mockery::on(fn (Server $value): bool => $value->id === $server->id))
            ->andReturn($lists);
        $this->app->instance(WhmProvisioningService::class, $clientWhm);

        $this->actingAs($admin)
            ->get(route('admin.clients.cphulk', $client))
            ->assertOk()
            ->assertSee(route('admin.clients.cphulk.action', $client), false)
            ->assertSee('data-confirm="Remove 203.0.113.10 from whitelist?"', false)
            ->assertSee('data-confirm="Remove 198.51.100.25 from blacklist?"', false)
            ->assertDontSee('onclick=', false)
            ->assertDontSee('onsubmit=', false)
            ->assertDontSee('href="#"', false);

        $serverWhm = Mockery::mock(WhmProvisioningService::class);
        $serverWhm->shouldReceive('callWhmApi')
            ->once()
            ->with(Mockery::on(fn (Server $value): bool => $value->id === $server->id), 'cphulk_status')
            ->andReturn(['metadata' => ['result' => 1]]);
        $serverWhm->shouldReceive('callWhmApi')
            ->once()
            ->with(Mockery::on(fn (Server $value): bool => $value->id === $server->id), 'read_login_security_records', ['list_name' => 'black'])
            ->andReturn(['data' => ['records' => [['IP' => '198.51.100.25', 'LOGINTIME' => '2026-07-03 01:00:00']]]]);
        $serverWhm->shouldReceive('callWhmApi')
            ->once()
            ->with(Mockery::on(fn (Server $value): bool => $value->id === $server->id), 'read_login_security_records', ['list_name' => 'white'])
            ->andReturn(['data' => ['records' => [['IP' => '203.0.113.10', 'LOGINTIME' => '2026-07-03 01:00:00']]]]);
        $this->app->instance(WhmProvisioningService::class, $serverWhm);

        $this->actingAs($admin)
            ->get(route('admin.servers.cphulk', $server))
            ->assertOk()
            ->assertSee(route('admin.servers.cphulk.action', $server), false)
            ->assertSee('data-confirm="Are you sure you want to flush all temporary blocks from cPHulk?"', false)
            ->assertSee('data-confirm="Remove IP from blacklist?"', false)
            ->assertSee('data-confirm="Remove IP from whitelist?"', false)
            ->assertDontSee('onclick=', false)
            ->assertDontSee('onsubmit=', false)
            ->assertDontSee('href="#"', false);
    }

    public function test_admin_misc_management_destructive_actions_use_compiled_confirm_hook(): void
    {
        $admin = User::factory()->create();
        Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'manage settings', 'guard_name' => 'web']);
        $admin->assignRole('super-admin');
        $admin->givePermissionTo('manage settings');

        $article = KnowledgebaseArticle::create([
            'title' => 'DNS Basics',
            'slug' => 'dns-basics',
            'category' => 'Domains',
            'content' => 'DNS article body.',
            'views' => 5,
            'is_published' => true,
        ]);

        $product = Product::create([
            'name' => 'Starter Hosting',
            'type' => 'hosting',
            'description' => 'Starter plan',
            'pricing_type' => 'recurring',
            'require_domain' => true,
            'auto_setup' => 'payment',
            'is_active' => true,
        ]);
        $service = ClientService::create([
            'user_id' => User::factory()->create()->id,
            'product_id' => $product->id,
            'domain' => 'cancel-me.test',
            'status' => 'active',
            'billing_cycle' => 'monthly',
            'recurring_amount' => 10,
            'next_due_date' => now()->addMonth()->toDateString(),
        ]);
        $cancellation = Cancellation::create([
            'client_service_id' => $service->id,
            'type' => 'immediate',
            'reason' => 'No longer needed.',
            'status' => 'pending',
        ]);

        $ipAccess = IpAccess::create([
            'ip_address' => '198.51.100.25',
            'type' => 'blacklist',
            'notes' => 'Test rule',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.knowledgebase.index'))
            ->assertOk()
            ->assertSee(route('admin.knowledgebase.create'), false)
            ->assertSee(route('admin.knowledgebase.edit', $article), false)
            ->assertSee(route('admin.knowledgebase.destroy', $article), false)
            ->assertSee('data-confirm="Are you sure you want to delete this article?"', false)
            ->assertDontSee('onclick=', false)
            ->assertDontSee('onsubmit=', false)
            ->assertDontSee('href="#"', false);

        $this->actingAs($admin)
            ->get(route('admin.cancellations.index'))
            ->assertOk()
            ->assertSee(route('admin.services.show', $service), false)
            ->assertSee(route('admin.cancellations.destroy', $cancellation), false)
            ->assertSee(route('admin.cancellations.delete_request', $cancellation), false)
            ->assertSee('data-confirm="This will TERMINATE the service and complete the request. Are you sure?"', false)
            ->assertSee('data-confirm="This will delete the cancellation request without terminating the service. Continue?"', false)
            ->assertDontSee('onclick=', false)
            ->assertDontSee('onsubmit=', false)
            ->assertDontSee('href="#"', false);

        $this->actingAs($admin)
            ->get(route('admin.ip_access.index'))
            ->assertOk()
            ->assertSee(route('admin.ip_access.store'), false)
            ->assertSee(route('admin.ip_access.destroy', $ipAccess), false)
            ->assertSee('data-confirm="Remove this rule?"', false)
            ->assertDontSee('onclick=', false)
            ->assertDontSee('onsubmit=', false)
            ->assertDontSee('href="#"', false);
    }

    public function test_admin_ticket_index_bulk_actions_use_compiled_hooks(): void
    {
        $admin = User::factory()->create();
        Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $admin->assignRole('super-admin');

        $ticket = Ticket::create([
            'user_id' => User::factory()->create()->id,
            'department' => 'support',
            'subject' => 'Bulk action check',
            'status' => 'open',
            'priority' => 'medium',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.tickets.index'))
            ->assertOk()
            ->assertSee(route('admin.tickets.bulk'), false)
            ->assertSee(route('admin.tickets.export'), false)
            ->assertSee(route('admin.tickets.show', $ticket), false)
            ->assertSee('data-confirm="Are you sure you want to perform this bulk action?"', false)
            ->assertSee('data-check-all-target=".bulk-checkbox"', false)
            ->assertDontSee('document.getElementById(\'select-all\')', false)
            ->assertDontSee('onclick=', false)
            ->assertDontSee('onsubmit=', false)
            ->assertDontSee('href="#"', false);
    }

    public function test_admin_domain_detail_header_handles_long_domain_names(): void
    {
        $admin = User::factory()->create();
        Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $admin->assignRole('super-admin');

        $domain = Domain::create([
            'user_id' => User::factory()->create()->id,
            'domain_name' => 'very-long-customer-domain-name-for-mobile-header-testing.example.test',
            'status' => 'active',
            'registration_date' => now()->subMonth()->toDateString(),
            'expiry_date' => now()->addYear()->toDateString(),
            'auto_renew' => true,
            'nameservers' => ['ns1.example.test', 'ns2.example.test'],
            'recurring_amount' => 12,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.domains.show', $domain))
            ->assertOk()
            ->assertSee(route('admin.domains.index'), false)
            ->assertSee('min-w-0 truncate', false)
            ->assertSee('hidden sm:inline-flex shrink-0', false)
            ->assertSee('data-domain-tab="settings"', false)
            ->assertSee('data-add-dns-row', false)
            ->assertSee('data-add-email-row', false)
            ->assertSee('data-submit-on-change', false)
            ->assertDontSee('onclick=', false)
            ->assertDontSee('onchange=', false)
            ->assertDontSee('onsubmit=', false)
            ->assertDontSee('href="#"', false);
    }

    public function test_admin_domain_index_filter_uses_compiled_submit_hook(): void
    {
        $admin = User::factory()->create();
        Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $admin->assignRole('super-admin');

        $domain = Domain::create([
            'user_id' => User::factory()->create()->id,
            'domain_name' => 'admin-index-domain.test',
            'status' => 'active',
            'registration_date' => now()->subMonth()->toDateString(),
            'expiry_date' => now()->addYear()->toDateString(),
            'auto_renew' => true,
            'nameservers' => ['ns1.example.test', 'ns2.example.test'],
            'recurring_amount' => 12,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.domains.index'))
            ->assertOk()
            ->assertSee(route('admin.domains.index'), false)
            ->assertSee(route('admin.domains.transfer.create'), false)
            ->assertSee(route('admin.domains.create'), false)
            ->assertSee(route('admin.domains.show', $domain), false)
            ->assertSee('name="status" data-submit-on-change', false)
            ->assertDontSee('onchange=', false)
            ->assertDontSee('onclick=', false)
            ->assertDontSee('onsubmit=', false)
            ->assertDontSee('href="#"', false);
    }

    public function test_admin_domain_transfer_create_route_renders_transfer_page(): void
    {
        $admin = User::factory()->create();
        Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $admin->assignRole('super-admin');

        $this->actingAs($admin)
            ->get(route('admin.domains.transfer.create'))
            ->assertOk()
            ->assertSee('Transfer Domain')
            ->assertSee(route('admin.domains.transfer.process'), false);
    }

    public function test_client_domain_management_pages_resolve_real_routes(): void
    {
        $client = User::factory()->create();
        $domain = Domain::create([
            'user_id' => $client->id,
            'domain_name' => 'client-domain.test',
            'status' => 'active',
            'registration_date' => now()->subMonth()->toDateString(),
            'expiry_date' => now()->addYear()->toDateString(),
            'auto_renew' => true,
            'nameservers' => ['ns1.client-domain.test', 'ns2.client-domain.test'],
            'recurring_amount' => 12,
        ]);

        $this->actingAs($client)
            ->get(route('client.domains.index'))
            ->assertOk()
            ->assertSee(route('client.domains.search'), false)
            ->assertSee(route('client.domains.show', $domain), false)
            ->assertDontSee('href="#"', false);

        $this->actingAs($client)
            ->get(route('client.domains.show', $domain))
            ->assertOk()
            ->assertSee(route('client.domains.index'), false)
            ->assertSee(route('client.domains.dns', $domain), false)
            ->assertDontSee('href="#"', false);
    }

    public function test_admin_ticket_status_route_is_published_and_updates_ticket(): void
    {
        $admin = User::factory()->create();
        Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $admin->assignRole('super-admin');

        $ticket = Ticket::create([
            'user_id' => User::factory()->create()->id,
            'department' => 'support',
            'subject' => 'Need help',
            'status' => 'open',
            'priority' => 'medium',
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.tickets.updateStatus', $ticket), ['status' => 'closed'])
            ->assertRedirect()
            ->assertSessionHas('status', 'Ticket status updated.');

        $this->assertSame('closed', $ticket->fresh()->status);
    }
}
