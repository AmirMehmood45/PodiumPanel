<?php

namespace Tests\Feature;

use App\Models\ClientService;
use App\Models\Domain;
use App\Models\Invoice;
use App\Models\ModuleAction;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductPricing;
use App\Models\Server;
use App\Models\Ticket;
use App\Models\TicketReply;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CommercialUiPolishTest extends TestCase
{
    use RefreshDatabase;

    public function test_core_admin_workflows_render_mobile_safe_polished_surfaces(): void
    {
        [$admin, $client, $service, $invoice, $domain, $ticket, $order] = $this->seedCommercialUiFixtures();

        $pages = [
            route('admin.dashboard') => ['data-mobile-sidebar', 'data-dashboard-revenue-chart'],
            route('admin.clients.index') => ['overflow-x-auto', route('admin.clients.show', $client)],
            route('admin.clients.show', $client) => [route('admin.services.show', $service), route('admin.invoices.show', $invoice)],
            route('admin.orders.index') => ['overflow-x-auto', route('admin.orders.show', $order)],
            route('admin.orders.show', $order) => [route('admin.clients.show', $client), route('admin.invoices.show', $invoice)],
            route('admin.domains.index') => ['overflow-x-auto', route('admin.domains.show', $domain)],
            route('admin.domains.show', $domain) => ['data-confirm=', 'Nameservers'],
            route('admin.invoices.index') => ['overflow-x-auto', route('admin.invoices.show', $invoice)],
            route('admin.invoices.show', $invoice) => ['invoice-printable-area', 'overflow-x-auto'],
            route('admin.services.show', $service) => ['data-confirm=', 'Module Actions'],
            route('admin.tickets.index') => ['overflow-x-auto', route('admin.tickets.show', $ticket)],
            route('admin.tickets.show', $ticket) => ['ticket-reply-message', 'data-confirm='],
            route('admin.products.index') => ['overflow-x-auto', route('admin.products.edit', $service->product)],
            route('admin.reports.index') => ['overflow-x-auto', route('admin.reports.export', ['report' => 'mrr'])],
            route('admin.servers.index') => ['overflow-x-auto', route('admin.servers.cphulk', $service->server)],
            route('admin.settings') => ['MODULE_MARKETPLACE_SIGNING_KEY', 'Stripe'],
            route('admin.module-marketplace.index') => ['Module Marketplace', 'overflow-x-auto'],
        ];

        foreach ($pages as $url => $requiredSnippets) {
            $response = $this->actingAs($admin)->get($url);

            $response->assertOk()
                ->assertSee('data-mobile-sidebar', false)
                ->assertSee('data-mobile-sidebar-open', false)
                ->assertSee('overflow-y-auto', false)
                ->assertDontSee('href="#"', false)
                ->assertDontSee('onclick=', false)
                ->assertDontSee('onsubmit=', false)
                ->assertDontSee('onchange=', false)
                ->assertDontSee('javascript:', false)
                ->assertDontSee('Not implemented', false)
                ->assertDontSee('Coming soon', false);

            foreach ($requiredSnippets as $snippet) {
                $this->assertStringContainsString(
                    $snippet,
                    $response->getContent(),
                    "Missing expected UI snippet [{$snippet}] on [{$url}]."
                );
            }
        }
    }

    public function test_core_client_commercial_workflows_keep_mobile_safe_responsive_patterns(): void
    {
        [, $client, $service, $invoice, $domain, $ticket, $order] = $this->seedCommercialUiFixtures();

        $pages = [
            route('dashboard') => ['data-mobile-sidebar', route('client.services.index')],
            route('client.services.index') => ['flex flex-col sm:flex-row', route('client.services.show', $service)],
            route('client.services.create') => ['grid grid-cols-1', 'Portal Hosting'],
            route('client.services.show', $service) => ['for="package-change-product"', 'aria-label="Copy server IP"'],
            route('client.orders.index') => ['overflow-x-auto', route('client.orders.show', $order)],
            route('client.orders.show', $order) => [route('client.invoices.show', $invoice), 'Order ORD-COMMERCIAL-001'],
            route('client.invoices.index') => ['overflow-x-auto', route('client.invoices.show', $invoice)],
            route('client.invoices.show', $invoice) => ['overflow-x-auto', 'Pay with Stripe'],
            route('client.tickets.index') => ['flex flex-col sm:flex-row', route('client.tickets.show', $ticket)],
            route('client.tickets.show', $ticket) => ['for="ticket-reply-message"', 'Portal ticket'],
            route('client.domains.index') => ['overflow-x-auto', route('client.domains.show', $domain)],
            route('client.domains.show', $domain) => ['Nameservers', route('client.domains.dns', $domain)],
            route('client.domains.dns', $domain) => ['Nameserver 1', 'Save Nameservers'],
            route('client.affiliates.index') => ['data-copy-target="#referralLinkInput"', 'AFFILIATE42'],
            route('client.knowledgebase.index') => ['for="knowledgebase-search"', 'Knowledgebase'],
            route('client.api-tokens.index') => ['flex flex-col sm:flex-row', 'Create Token', 'Active Tokens'],
            route('client.sub-accounts.index') => ['flex flex-col gap-4 sm:flex-row', 'data-modal-open="#invite-member-modal"'],
        ];

        foreach ($pages as $url => $requiredSnippets) {
            $response = $this->actingAs($client)->get($url);

            $response->assertOk()
                ->assertSee('data-mobile-sidebar', false)
                ->assertSee('data-mobile-sidebar-open', false)
                ->assertSee('overflow-y-auto', false)
                ->assertDontSee('href="#"', false)
                ->assertDontSee('onclick=', false)
                ->assertDontSee('onsubmit=', false)
                ->assertDontSee('onchange=', false)
                ->assertDontSee('javascript:', false)
                ->assertDontSee('Not implemented', false)
                ->assertDontSee('Coming soon', false);

            foreach ($requiredSnippets as $snippet) {
                $this->assertStringContainsString(
                    $snippet,
                    $response->getContent(),
                    "Missing expected UI snippet [{$snippet}] on [{$url}]."
                );
            }
        }
    }

    private function seedCommercialUiFixtures(): array
    {
        Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'client', 'guard_name' => 'web']);

        $admin = User::factory()->create([
            'name' => 'Commercial Admin',
            'email' => 'commercial-admin@example.test',
        ]);
        $admin->assignRole('super-admin');

        $client = User::factory()->create([
            'name' => 'Commercial Client',
            'email' => 'commercial-client@example.test',
            'referral_code' => 'AFFILIATE42',
        ]);
        $client->assignRole('client');

        $product = Product::create([
            'name' => 'Portal Hosting',
            'type' => 'hosting',
            'description' => 'Commercial UI hosting plan.',
            'pricing_type' => 'recurring',
            'require_domain' => true,
            'auto_setup' => 'payment',
            'is_active' => true,
            'whm_package' => 'portal_basic',
        ]);
        ProductPricing::create([
            'product_id' => $product->id,
            'currency_code' => 'USD',
            'setup_fee' => 0,
            'monthly' => 25,
            'quarterly' => 75,
            'semi_annually' => 150,
            'annually' => 250,
            'biennially' => 500,
            'triennially' => 750,
        ]);
        $upgradeProduct = Product::create([
            'name' => 'Portal Hosting Plus',
            'type' => 'hosting',
            'description' => 'Commercial UI upgrade plan.',
            'pricing_type' => 'recurring',
            'require_domain' => true,
            'auto_setup' => 'payment',
            'is_active' => true,
            'whm_package' => 'portal_plus',
        ]);
        ProductPricing::create([
            'product_id' => $upgradeProduct->id,
            'currency_code' => 'USD',
            'setup_fee' => 0,
            'monthly' => 45,
            'quarterly' => 135,
            'semi_annually' => 270,
            'annually' => 450,
            'biennially' => 900,
            'triennially' => 1350,
        ]);

        $server = Server::create([
            'name' => 'Commercial cPanel',
            'hostname' => 'mockhost.commercial.local',
            'ip_address' => '198.51.100.25',
            'type' => 'cpanel',
            'username' => 'root',
            'api_token' => Crypt::encryptString('mock-token'),
            'max_accounts' => 100,
            'active_accounts' => 1,
            'status' => 'active',
        ]);

        $service = ClientService::create([
            'user_id' => $client->id,
            'product_id' => $product->id,
            'server_id' => $server->id,
            'username' => 'commercial',
            'password' => Crypt::encryptString('secret'),
            'domain' => 'commercial-client.test',
            'status' => 'active',
            'billing_cycle' => 'monthly',
            'recurring_amount' => 25,
            'next_due_date' => now()->addMonth()->toDateString(),
        ]);
        ModuleAction::create([
            'client_service_id' => $service->id,
            'user_id' => $admin->id,
            'action' => 'provision',
            'status' => ModuleAction::STATUS_FAILED,
            'source' => 'admin',
            'last_error' => 'Mock provider timeout during UI acceptance.',
            'payload' => ['domain' => 'commercial-client.test'],
            'last_attempted_at' => now(),
        ]);

        $invoice = Invoice::create([
            'user_id' => $client->id,
            'invoice_number' => 'INV-COMMERCIAL-001',
            'status' => 'unpaid',
            'subtotal' => 25,
            'tax' => 0,
            'total' => 25,
            'currency' => 'USD',
            'due_date' => now()->addWeek()->toDateString(),
        ]);
        $invoice->items()->create([
            'description' => 'Portal Hosting - commercial-client.test',
            'amount' => 25,
        ]);

        $domain = Domain::create([
            'user_id' => $client->id,
            'domain_name' => 'commercial-client.test',
            'registrar' => 'namecheap',
            'status' => 'active',
            'registration_date' => now()->subMonth()->toDateString(),
            'expiry_date' => now()->addYear()->toDateString(),
            'auto_renew' => true,
            'nameservers' => ['ns1.example.test', 'ns2.example.test'],
            'dns_records' => [
                ['type' => 'A', 'host' => '@', 'value' => '198.51.100.25', 'ttl' => 1800],
            ],
            'recurring_amount' => 12,
        ]);

        $ticket = Ticket::create([
            'user_id' => $client->id,
            'department' => 'technical',
            'subject' => 'Portal ticket',
            'status' => 'open',
            'priority' => 'medium',
            'first_response_due_at' => now()->addHours(12),
            'resolution_due_at' => now()->addHours(48),
            'sla_status' => 'pending',
        ]);
        TicketReply::create([
            'ticket_id' => $ticket->id,
            'user_id' => $client->id,
            'message' => 'Initial commercial UI ticket message.',
        ]);

        $order = Order::create([
            'order_number' => 'ORD-COMMERCIAL-001',
            'user_id' => $client->id,
            'product_id' => $product->id,
            'client_service_id' => $service->id,
            'invoice_id' => $invoice->id,
            'status' => Order::STATUS_PENDING_PAYMENT,
            'total_amount' => 25,
            'ip_address' => '127.0.0.1',
        ]);

        return [$admin, $client, $service, $invoice, $domain, $ticket, $order];
    }
}
