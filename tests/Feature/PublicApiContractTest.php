<?php

namespace Tests\Feature;

use App\Http\Controllers\AuthController;
use App\Models\ClientService;
use App\Models\Domain;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Order;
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
                $controller === AuthController::class || str_starts_with((string) $controller, 'App\\Http\\Controllers\\Api\\') || str_starts_with((string) $controller, 'Modules\\') || str_starts_with((string) $controller, 'Modules\\'),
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

    public function test_versioned_client_domain_and_order_api_returns_json_and_enforces_owner_scope(): void
    {
        $client = User::factory()->create();
        $otherClient = User::factory()->create();
        $product = $this->createProduct('API Hosting');
        $service = $this->createService($client, $product, 'client-api.example');
        $invoice = $this->createInvoice($client, 20);
        $domain = Domain::create([
            'user_id' => $client->id,
            'domain_name' => 'client-api.example',
            'registrar' => 'namecheap',
            'status' => 'active',
            'transfer_auth_code' => 'secret-epp-code',
            'registration_date' => now()->subYear()->toDateString(),
            'expiry_date' => now()->addYear()->toDateString(),
            'recurring_amount' => 14.95,
        ]);
        $otherDomain = Domain::create([
            'user_id' => $otherClient->id,
            'domain_name' => 'not-owned.example',
            'status' => 'active',
            'recurring_amount' => 14.95,
        ]);
        $order = Order::create([
            'user_id' => $client->id,
            'product_id' => $product->id,
            'client_service_id' => $service->id,
            'invoice_id' => $invoice->id,
            'order_number' => Order::nextOrderNumber(),
            'total_amount' => 20,
            'status' => Order::STATUS_PENDING_PAYMENT,
            'billing_cycle' => 'monthly',
            'domain' => 'client-api.example',
        ]);
        $otherOrder = Order::create([
            'user_id' => $otherClient->id,
            'product_id' => $product->id,
            'order_number' => Order::nextOrderNumber(),
            'total_amount' => 10,
            'status' => Order::STATUS_PENDING_PAYMENT,
            'billing_cycle' => 'monthly',
            'domain' => 'not-owned.example',
        ]);

        Sanctum::actingAs($client);

        $this->getJson('/api/v1/client/domains')
            ->assertOk()
            ->assertJsonPath('data.0.id', $domain->id)
            ->assertJsonMissingPath('data.0.transfer_auth_code')
            ->assertJsonPath('meta.total', 1);

        $this->getJson("/api/v1/client/domains/{$domain->id}")
            ->assertOk()
            ->assertJsonPath('data.domain_name', 'client-api.example')
            ->assertJsonMissingPath('data.transfer_auth_code');

        $this->getJson("/api/v1/client/domains/{$otherDomain->id}")
            ->assertNotFound();

        $this->getJson('/api/v1/client/orders')
            ->assertOk()
            ->assertJsonPath('data.0.id', $order->id)
            ->assertJsonPath('data.0.product.name', 'API Hosting')
            ->assertJsonPath('meta.total', 1);

        $this->getJson("/api/v1/client/orders/{$order->id}")
            ->assertOk()
            ->assertJsonPath('data.order_number', $order->order_number)
            ->assertJsonPath('data.service.domain', 'client-api.example');

        $this->getJson("/api/v1/client/orders/{$otherOrder->id}")
            ->assertNotFound();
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

    public function test_versioned_admin_domain_service_and_order_api_contracts(): void
    {
        $admin = $this->actingAsSeededAdmin();
        $client = User::factory()->create();
        $product = $this->createProduct('Admin API Hosting');
        $service = $this->createService($client, $product, 'admin-api.example');
        $server = Server::create([
            'name' => 'API Service Server',
            'hostname' => 'api-service.example.test',
            'ip_address' => '192.0.2.20',
            'type' => 'cpanel',
            'username' => 'root',
            'api_token' => 'server-secret-token',
            'max_accounts' => 100,
            'active_accounts' => 1,
            'status' => 'active',
        ]);
        $service->update(['server_id' => $server->id]);
        $invoice = $this->createInvoice($client, 30);
        $domain = Domain::create([
            'user_id' => $client->id,
            'domain_name' => 'admin-api.example',
            'registrar' => 'namecheap',
            'status' => 'active',
            'transfer_auth_code' => 'admin-secret-epp',
            'registration_date' => now()->subYear()->toDateString(),
            'expiry_date' => now()->addYear()->toDateString(),
            'recurring_amount' => 14.95,
        ]);
        $approvableOrder = Order::create([
            'user_id' => $client->id,
            'product_id' => $product->id,
            'client_service_id' => $service->id,
            'invoice_id' => $invoice->id,
            'order_number' => Order::nextOrderNumber(),
            'total_amount' => 0,
            'status' => Order::STATUS_PENDING_SETUP,
            'billing_cycle' => 'monthly',
            'domain' => 'admin-api.example',
        ]);
        $cancelService = $this->createService($client, $product, 'cancel-api.example');
        $cancelInvoice = $this->createInvoice($client, 12);
        $cancellableOrder = Order::create([
            'user_id' => $client->id,
            'product_id' => $product->id,
            'client_service_id' => $cancelService->id,
            'invoice_id' => $cancelInvoice->id,
            'order_number' => Order::nextOrderNumber(),
            'total_amount' => 12,
            'status' => Order::STATUS_PENDING_PAYMENT,
            'billing_cycle' => 'monthly',
            'domain' => 'cancel-api.example',
        ]);

        $this->getJson('/api/v1/admin/domains?search=admin-api.example')
            ->assertOk()
            ->assertJsonPath('data.0.id', $domain->id)
            ->assertJsonPath('data.0.user.email', $client->email)
            ->assertJsonMissingPath('data.0.transfer_auth_code')
            ->assertJsonPath('meta.total', 1);

        $this->getJson("/api/v1/admin/domains/{$domain->id}")
            ->assertOk()
            ->assertJsonPath('data.domain_name', 'admin-api.example')
            ->assertJsonMissingPath('data.transfer_auth_code');

        $this->getJson('/api/v1/admin/services?search=api.example')
            ->assertOk()
            ->assertJsonPath('data.0.user.email', $client->email)
            ->assertJsonPath('meta.total', 2);

        $this->getJson("/api/v1/admin/services/{$service->id}")
            ->assertOk()
            ->assertJsonPath('data.domain', 'admin-api.example')
            ->assertJsonPath('data.user.email', $client->email)
            ->assertJsonPath('data.server.hostname', 'api-service.example.test')
            ->assertJsonMissingPath('data.server.api_token');

        $this->getJson('/api/v1/admin/orders?search=api.example')
            ->assertOk()
            ->assertJsonPath('meta.total', 2);

        $this->getJson("/api/v1/admin/orders/{$approvableOrder->id}")
            ->assertOk()
            ->assertJsonPath('data.order_number', $approvableOrder->order_number);

        $this->postJson("/api/v1/admin/orders/{$approvableOrder->id}/approve")
            ->assertOk()
            ->assertJsonPath('message', 'Order approved successfully.')
            ->assertJsonPath('order.status', Order::STATUS_ACTIVE);

        $this->postJson("/api/v1/admin/orders/{$cancellableOrder->id}/cancel")
            ->assertOk()
            ->assertJsonPath('message', 'Order cancelled successfully.')
            ->assertJsonPath('order.status', Order::STATUS_CANCELLED);

        $this->assertDatabaseHas('client_services', [
            'id' => $service->id,
            'status' => 'active',
        ]);
        $this->assertDatabaseHas('client_services', [
            'id' => $cancelService->id,
            'status' => 'cancelled',
        ]);
        $this->assertAuthenticatedAs($admin);
    }

    public function test_openapi_document_covers_versioned_api_contract(): void
    {
        $document = file_get_contents(base_path('docs/openapi.yaml'));

        $this->assertIsString($document);
        $this->assertStringContainsString('version: 1.0.0', $document);
        $this->assertStringContainsString('url: /api/v1', $document);

        foreach ([
            '/client/domains:',
            '/client/orders:',
            '/admin/domains:',
            '/admin/services:',
            '/admin/orders:',
            '/admin/orders/{order}/approve:',
            '/admin/orders/{order}/cancel:',
        ] as $path) {
            $this->assertStringContainsString($path, $document);
        }
    }

    public function test_commercial_api_and_webhook_surface_is_published_and_documented(): void
    {
        $routes = collect(Route::getRoutes())->mapWithKeys(function ($route): array {
            return [$route->uri() => $route];
        });

        $requiredVersionedUris = [
            'api/v1/client/invoices',
            'api/v1/client/invoices/{invoice}',
            'api/v1/client/invoices/{invoice}/pay',
            'api/v1/client/services',
            'api/v1/client/services/{service}',
            'api/v1/client/services/order',
            'api/v1/client/domains',
            'api/v1/client/domains/{domain}',
            'api/v1/client/orders',
            'api/v1/client/orders/{order}',
            'api/v1/client/tickets',
            'api/v1/client/tickets/{ticket}/reply',
            'api/v1/admin/invoices',
            'api/v1/admin/invoices/{invoice}/refund',
            'api/v1/admin/orders',
            'api/v1/admin/orders/{order}',
            'api/v1/admin/orders/{order}/approve',
            'api/v1/admin/orders/{order}/cancel',
            'api/v1/admin/domains',
            'api/v1/admin/domains/{domain}',
            'api/v1/admin/services',
            'api/v1/admin/services/{service}',
            'api/v1/admin/servers',
            'api/v1/admin/tickets',
            'api/v1/admin/tickets/{ticket}/reply',
            'api/v1/admin/tickets/{ticket}/summarize',
            'api/v1/admin/tickets/{ticket}/ai-draft',
            'api/v1/admin/products',
            'api/v1/admin/webhooks',
            'api/v1/admin/webhooks/{webhook}',
            'api/v1/admin/webhooks/{webhook}/test',
            'api/v1/admin/webhooks/{webhook}/deliveries/{delivery}/retry',
        ];

        foreach ($requiredVersionedUris as $uri) {
            $this->assertArrayHasKey($uri, $routes, "Missing commercial API route [{$uri}].");
            $this->assertContains('auth:sanctum', $routes[$uri]->gatherMiddleware(), "Route [{$uri}] is not Sanctum protected.");
            $this->assertContains('zero.trust', $routes[$uri]->gatherMiddleware(), "Route [{$uri}] is not zero-trust protected.");
        }

        foreach ([
            'api/client/invoices',
            'api/client/services/order',
            'api/client/domains',
            'api/client/orders',
            'api/admin/orders/{order}/approve',
            'api/admin/webhooks',
            'api/admin/webhooks/{webhook}/deliveries/{delivery}/retry',
        ] as $legacyUri) {
            $this->assertArrayHasKey($legacyUri, $routes, "Missing legacy compatibility API route [{$legacyUri}].");
        }

        $providerWebhook = Route::getRoutes()->getByName('payment.webhooks');
        $this->assertNotNull($providerWebhook);
        $this->assertSame('payment/webhooks/{gateway}', $providerWebhook->uri());
        $this->assertSame(['POST'], array_values(array_diff($providerWebhook->methods(), ['HEAD'])));
        $this->assertSame('stripe|paypal|jazzcash', $providerWebhook->wheres['gateway'] ?? null);

        $document = file_get_contents(base_path('docs/openapi.yaml'));
        $this->assertIsString($document);

        foreach ([
            '/client/invoices:',
            '/client/services/order:',
            '/client/domains:',
            '/client/orders:',
            '/client/tickets:',
            '/admin/invoices:',
            '/admin/orders:',
            '/admin/domains:',
            '/admin/services:',
            '/admin/servers:',
            '/admin/tickets:',
            '/admin/products:',
            '/admin/webhooks:',
            '/admin/webhooks/{webhook}/deliveries/{delivery}/retry:',
        ] as $path) {
            $this->assertStringContainsString($path, $document);
        }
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

    private function createProduct(string $name): Product
    {
        $product = Product::create([
            'name' => $name,
            'type' => 'hosting',
            'pricing_type' => 'recurring',
            'require_domain' => true,
            'auto_setup' => 'payment',
            'is_active' => true,
        ]);

        ProductPricing::create([
            'product_id' => $product->id,
            'currency_code' => 'USD',
            'monthly' => 10,
            'setup_fee' => 0,
        ]);

        return $product;
    }

    private function createService(User $user, Product $product, string $domain): ClientService
    {
        return ClientService::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'domain' => $domain,
            'status' => 'pending',
            'billing_cycle' => 'monthly',
            'recurring_amount' => 10,
            'next_due_date' => now(),
        ]);
    }
}
