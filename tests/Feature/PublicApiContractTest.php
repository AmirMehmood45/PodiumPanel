<?php

namespace Tests\Feature;

use App\Http\Controllers\AuthController;
use App\Models\ClientService;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Product;
use App\Models\ProductPricing;
use App\Models\Server;
use App\Models\Ticket;
use App\Models\TicketReply;
use App\Models\User;
use Database\Seeders\InitialDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PublicApiContractTest extends TestCase
{
    use RefreshDatabase;

    public function test_published_api_routes_use_dedicated_json_controllers(): void
    {
        foreach (Route::getRoutes() as $route) {
            if (!str_starts_with($route->uri(), 'api/')) {
                continue;
            }

            $action = $route->getAction('uses');

            if ($action instanceof \Closure) {
                continue;
            }

            $controller = is_string($action) ? explode('@', $action)[0] : ($action[0] ?? null);

            $this->assertTrue(
                $controller === AuthController::class || str_starts_with((string) $controller, 'App\\Http\\Controllers\\Api\\'),
                "API route [{$route->uri()}] uses non-API controller [{$controller}]."
            );
        }
    }

    public function test_client_invoice_api_returns_json_and_enforces_owner_scope(): void
    {
        $client = User::factory()->create();
        $invoice = $this->createInvoice($client, 25);
        InvoiceItem::create([
            'invoice_id' => $invoice->id,
            'description' => 'Hosting',
            'amount' => 25,
            'tax' => 0,
        ]);

        $otherInvoice = $this->createInvoice(User::factory()->create(), 10);

        Sanctum::actingAs($client);

        $this->getJson('/api/client/invoices')
            ->assertOk()
            ->assertJsonPath('data.0.id', $invoice->id)
            ->assertJsonPath('meta.total', 1);

        $this->getJson("/api/client/invoices/{$invoice->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $invoice->id)
            ->assertJsonCount(1, 'data.items');

        $this->getJson("/api/client/invoices/{$otherInvoice->id}")
            ->assertNotFound();

        $this->postJson("/api/client/invoices/{$invoice->id}/pay", ['gateway' => 'stripe'])
            ->assertStatus(409)
            ->assertJsonPath('message', 'Online payments are unavailable until gateway verification is configured. Please use the payment instructions on this invoice or contact support.');
    }

    public function test_client_service_api_returns_json_and_order_contract(): void
    {
        $client = User::factory()->create();
        $product = Product::create([
            'name' => 'Managed VPS',
            'type' => 'hosting',
            'pricing_type' => 'recurring',
            'require_domain' => false,
            'auto_setup' => 'payment',
            'is_active' => true,
        ]);
        ProductPricing::create([
            'product_id' => $product->id,
            'currency_code' => 'USD',
            'monthly' => 12.50,
            'setup_fee' => 2.50,
        ]);

        Sanctum::actingAs($client);

        $this->postJson('/api/client/services/order', [
            'product_id' => $product->id,
            'domain' => 'api-contract.test',
            'billing_cycle' => 'monthly',
        ])
            ->assertCreated()
            ->assertJsonPath('message', 'Service ordered successfully.')
            ->assertJsonPath('service.domain', 'api-contract.test')
            ->assertJsonPath('invoice.total', 15);

        $service = ClientService::where('user_id', $client->id)->firstOrFail();

        $this->getJson('/api/client/services')
            ->assertOk()
            ->assertJsonPath('data.0.id', $service->id);

        $this->getJson("/api/client/services/{$service->id}")
            ->assertOk()
            ->assertJsonPath('data.product.name', 'Managed VPS');
    }

    public function test_client_ticket_api_returns_json_and_enforces_owner_scope(): void
    {
        $client = User::factory()->create();
        $otherTicket = Ticket::create([
            'user_id' => User::factory()->create()->id,
            'department' => 'support',
            'subject' => 'Other issue',
            'status' => 'open',
            'priority' => 'low',
        ]);

        Sanctum::actingAs($client);

        $this->postJson('/api/client/tickets', [
            'department' => 'support',
            'subject' => 'API ticket',
            'message' => 'Need help through the API.',
            'priority' => 'medium',
        ])
            ->assertCreated()
            ->assertJsonPath('message', 'Ticket created successfully.')
            ->assertJsonPath('ticket.subject', 'API ticket');

        $ticket = Ticket::where('user_id', $client->id)->firstOrFail();

        $this->postJson("/api/client/tickets/{$ticket->id}/reply", [
            'message' => 'Adding more detail.',
        ])
            ->assertOk()
            ->assertJsonPath('message', 'Reply added successfully.')
            ->assertJsonCount(2, 'ticket.replies');

        $this->postJson("/api/client/tickets/{$otherTicket->id}/reply", [
            'message' => 'Not mine.',
        ])->assertNotFound();
    }

    public function test_admin_api_indexes_and_mutations_return_json_contracts(): void
    {
        $admin = $this->actingAsSeededAdmin();
        $client = User::factory()->create();
        $invoice = $this->createInvoice($client, 40, 'paid');
        $ticket = Ticket::create([
            'user_id' => $client->id,
            'department' => 'technical',
            'subject' => 'API summary',
            'status' => 'open',
            'priority' => 'high',
        ]);
        TicketReply::create([
            'ticket_id' => $ticket->id,
            'user_id' => $client->id,
            'message' => 'The API should summarize this.',
        ]);
        Server::create([
            'name' => 'Server 1',
            'hostname' => 'server1.example.test',
            'ip_address' => '192.0.2.10',
            'type' => 'cpanel',
            'username' => 'root',
            'api_token' => 'encrypted-secret',
            'max_accounts' => 100,
            'active_accounts' => 0,
            'status' => 'active',
        ]);

        $this->getJson('/api/admin/invoices')
            ->assertOk()
            ->assertJsonPath('data.0.id', $invoice->id)
            ->assertJsonPath('meta.total', 1);

        $this->getJson('/api/admin/servers')
            ->assertOk()
            ->assertJsonMissingPath('data.0.api_token');

        $this->postJson('/api/admin/products', [
            'name' => 'API Product',
            'type' => 'hosting',
            'pricing_type' => 'recurring',
            'require_domain' => true,
            'auto_setup' => 'payment',
            'is_active' => true,
            'currency_code' => 'USD',
            'monthly' => 19.95,
        ])
            ->assertCreated()
            ->assertJsonPath('message', 'Product created successfully.')
            ->assertJsonPath('product.pricings.0.monthly', '19.95');

        $this->postJson("/api/admin/tickets/{$ticket->id}/reply", [
            'message' => 'Admin response through API.',
            'status' => 'answered',
        ])
            ->assertOk()
            ->assertJsonPath('message', 'Reply added and ticket status updated.')
            ->assertJsonPath('ticket.status', 'answered');

        $this->postJson("/api/admin/tickets/{$ticket->id}/summarize")
            ->assertOk()
            ->assertJsonPath('message', 'Ticket summary generated successfully.');

        $this->postJson("/api/admin/invoices/{$invoice->id}/refund")
            ->assertOk()
            ->assertJsonPath('message', 'Invoice refunded successfully.')
            ->assertJsonPath('invoice.status', 'refunded');

        $this->assertAuthenticatedAs($admin);
    }

    private function actingAsSeededAdmin(): User
    {
        $this->seed(InitialDataSeeder::class);

        $admin = User::where('email', 'admin@admin.com')->firstOrFail();
        Sanctum::actingAs($admin);

        return $admin;
    }

    private function createInvoice(User $user, float $total, string $status = 'unpaid'): Invoice
    {
        return Invoice::create([
            'user_id' => $user->id,
            'status' => $status,
            'subtotal' => $total,
            'tax' => 0,
            'total' => $total,
            'currency' => 'USD',
            'due_date' => now()->addWeek()->toDateString(),
            'paid_at' => $status === 'paid' ? now() : null,
        ]);
    }
}
