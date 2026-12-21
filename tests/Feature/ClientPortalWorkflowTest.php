<?php

namespace Tests\Feature;

use App\Models\ClientService;
use App\Models\Domain;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductPricing;
use App\Models\Server;
use App\Models\Ticket;
use App\Models\TicketReply;
use App\Models\UptimeMonitor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

class ClientPortalWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_core_client_portal_pages_render_accessible_mobile_safe_workflows(): void
    {
        $client = User::factory()->create([
            'name' => 'Portal Client',
            'email' => 'portal-client@example.test',
            'referral_code' => 'PORTAL24',
        ]);

        $product = Product::create([
            'name' => 'Portal Hosting',
            'type' => 'hosting',
            'description' => 'Hosting plan for portal acceptance.',
            'pricing_type' => 'recurring',
            'require_domain' => true,
            'auto_setup' => 'payment',
            'is_active' => true,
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
            'description' => 'Upgrade plan for portal acceptance.',
            'pricing_type' => 'recurring',
            'require_domain' => true,
            'auto_setup' => 'payment',
            'is_active' => true,
        ]);
        ProductPricing::create([
            'product_id' => $upgradeProduct->id,
            'currency_code' => 'USD',
            'setup_fee' => 0,
            'monthly' => 40,
            'quarterly' => 120,
            'semi_annually' => 240,
            'annually' => 400,
            'biennially' => 800,
            'triennially' => 1200,
        ]);

        $server = Server::create([
            'name' => 'Mock cPanel',
            'hostname' => 'mockhost.portal.local',
            'ip_address' => '198.51.100.20',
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
            'username' => 'portaluser',
            'password' => Crypt::encryptString('secret'),
            'domain' => 'portal-client.test',
            'status' => 'active',
            'billing_cycle' => 'monthly',
            'recurring_amount' => 25,
            'next_due_date' => now()->addMonth()->toDateString(),
        ]);
        UptimeMonitor::create([
            'client_service_id' => $service->id,
            'url' => 'https://portal-client.test',
            'status' => 'up',
        ]);

        $invoice = Invoice::create([
            'user_id' => $client->id,
            'status' => 'unpaid',
            'subtotal' => 25,
            'tax' => 0,
            'total' => 25,
            'currency' => 'USD',
            'due_date' => now()->addWeek()->toDateString(),
        ]);
        $invoice->items()->create([
            'description' => 'Portal Hosting - portal-client.test',
            'amount' => 25,
        ]);

        $domain = Domain::create([
            'user_id' => $client->id,
            'domain_name' => 'portal-client.test',
            'registrar' => 'namecheap',
            'status' => 'active',
            'registration_date' => now()->subMonth()->toDateString(),
            'expiry_date' => now()->addYear()->toDateString(),
            'auto_renew' => true,
            'nameservers' => ['ns1.example.test', 'ns2.example.test'],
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
            'message' => 'Initial portal ticket message.',
        ]);

        Order::create([
            'order_number' => 'ORD-PORTAL-001',
            'user_id' => $client->id,
            'product_id' => $product->id,
            'client_service_id' => $service->id,
            'invoice_id' => $invoice->id,
            'status' => Order::STATUS_PENDING_PAYMENT,
            'total_amount' => 25,
            'ip_address' => '127.0.0.1',
        ]);

        $pages = [
            route('dashboard'),
            route('client.services.index'),
            route('client.services.create'),
            route('client.services.show', $service),
            route('client.invoices.index'),
            route('client.invoices.show', $invoice),
            route('client.tickets.index'),
            route('client.tickets.create'),
            route('client.tickets.show', $ticket),
            route('client.domains.index'),
            route('client.domains.dns', $domain),
            route('client.orders.index'),
            route('client.affiliates.index'),
            route('client.knowledgebase.index'),
        ];

        foreach ($pages as $url) {
            $this->actingAs($client)
                ->get($url)
                ->assertOk()
                ->assertDontSee('href="#"', false)
                ->assertDontSee('onclick=', false)
                ->assertDontSee('onsubmit=', false)
                ->assertDontSee('onchange=', false);
        }

        $this->actingAs($client)
            ->get(route('client.services.index'))
            ->assertSee('for="service-search"', false)
            ->assertSee('id="service-status"', false)
            ->assertSee(route('client.services.show', $service), false);

        $this->actingAs($client)
            ->get(route('client.services.create'))
            ->assertSee('for="domain-' . $product->id . '"', false)
            ->assertSee('for="billing-cycle-' . $product->id . '"', false);

        $this->actingAs($client)
            ->get(route('client.services.show', $service))
            ->assertSee('for="package-change-product"', false)
            ->assertSee('for="uptime-url"', false)
            ->assertSee('aria-label="Delete monitor https://portal-client.test"', false)
            ->assertSee('for="cancellation-reason"', false)
            ->assertSee('aria-label="Copy server IP"', false)
            ->assertSee('for="whitelist-ip-address"', false);

        $this->actingAs($client)
            ->get(route('client.invoices.index'))
            ->assertSee('for="invoice-search"', false)
            ->assertSee('for="invoice-status"', false)
            ->assertSee('class="overflow-x-auto"', false)
            ->assertSee('for="selectAll"', false)
            ->assertSee('for="invoice-' . $invoice->id . '"', false);

        $this->actingAs($client)
            ->get(route('client.tickets.create'))
            ->assertSee('for="ticket-department"', false)
            ->assertSee('for="ticket-priority"', false)
            ->assertSee('for="ticket-subject"', false)
            ->assertSee('for="ticket-message"', false)
            ->assertSee('for="ticket-attachments"', false);

        $this->actingAs($client)
            ->get(route('client.tickets.show', $ticket))
            ->assertSee('for="ticket-reply-message"', false)
            ->assertSee('for="ticket-reply-attachments"', false);
    }
}
