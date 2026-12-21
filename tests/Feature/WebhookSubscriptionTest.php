<?php

namespace Tests\Feature;

use App\Jobs\DispatchWebhookDelivery;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductPricing;
use App\Models\Ticket;
use App\Models\User;
use App\Models\WebhookDelivery;
use App\Models\WebhookSubscription;
use App\Services\InvoicePaymentCompletionService;
use Database\Seeders\InitialDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class WebhookSubscriptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_manage_webhook_subscriptions_without_exposing_secrets(): void
    {
        $admin = $this->actingAsSeededAdmin();

        $response = $this->postJson('/api/v1/admin/webhooks', [
            'name' => 'Billing sink',
            'url' => 'https://hooks.example.test/whmcs',
            'secret' => 'super-secret-signing-key',
            'events' => ['invoice.paid', 'order.approved'],
        ])
            ->assertCreated()
            ->assertJsonPath('message', 'Webhook subscription created successfully.')
            ->assertJsonPath('subscription.name', 'Billing sink')
            ->assertJsonMissingPath('subscription.secret')
            ->assertJsonPath('signing_secret', 'super-secret-signing-key');

        $webhookId = $response->json('subscription.id');

        $this->getJson('/api/v1/admin/webhooks')
            ->assertOk()
            ->assertJsonPath('data.0.id', $webhookId)
            ->assertJsonMissingPath('data.0.secret');

        $this->putJson("/api/v1/admin/webhooks/{$webhookId}", [
            'name' => 'Billing and support sink',
            'url' => 'https://hooks.example.test/updated',
            'events' => ['invoice.paid', 'ticket.created'],
            'is_active' => false,
        ])
            ->assertOk()
            ->assertJsonPath('subscription.name', 'Billing and support sink')
            ->assertJsonPath('subscription.is_active', false)
            ->assertJsonMissingPath('subscription.secret');

        $this->assertDatabaseHas('webhook_subscriptions', [
            'id' => $webhookId,
            'created_by_id' => $admin->id,
            'name' => 'Billing and support sink',
            'is_active' => false,
        ]);
    }

    public function test_webhook_subscription_api_requires_settings_permission(): void
    {
        $this->seed(InitialDataSeeder::class);

        $support = User::factory()->create();
        $support->assignRole('support-staff');
        Sanctum::actingAs($support);

        $this->getJson('/api/v1/admin/webhooks')->assertForbidden();
        $this->postJson('/api/v1/admin/webhooks', [
            'name' => 'Forbidden',
            'url' => 'https://hooks.example.test/forbidden',
            'events' => ['invoice.paid'],
        ])->assertForbidden();
    }

    public function test_invoice_paid_event_creates_signed_delivery_and_marks_success(): void
    {
        Http::fake([
            'https://hooks.example.test/whmcs' => Http::response(['ok' => true], 202),
        ]);

        $client = User::factory()->create();
        $invoice = $this->createInvoice($client, 25);
        $subscription = WebhookSubscription::create([
            'name' => 'Billing sink',
            'url' => 'https://hooks.example.test/whmcs',
            'secret' => 'super-secret-signing-key',
            'events' => ['invoice.paid'],
            'is_active' => true,
        ]);

        $completed = app(InvoicePaymentCompletionService::class)
            ->recordVerifiedPayment($invoice, 'stripe', 'pi_webhook_contract', 25, 'USD');

        $this->assertTrue($completed);

        $delivery = WebhookDelivery::where('webhook_subscription_id', $subscription->id)->sole();
        $this->assertSame(WebhookDelivery::STATUS_DELIVERED, $delivery->status);
        $this->assertSame('invoice.paid', $delivery->event);
        $this->assertSame(1, $delivery->attempts);
        $this->assertSame(202, $delivery->response_status);
        $this->assertNotNull($delivery->delivered_at);

        Http::assertSent(function ($request) use ($delivery): bool {
            $timestamp = $request->header('X-Webhook-Timestamp')[0] ?? '';
            $expected = DispatchWebhookDelivery::signature(
                'super-secret-signing-key',
                $timestamp,
                $delivery->payload,
            );

            return $request->url() === 'https://hooks.example.test/whmcs'
                && ($request->header('X-Webhook-Event')[0] ?? null) === 'invoice.paid'
                && ($request->header('X-Webhook-Delivery')[0] ?? null) === (string) $delivery->event_id
                && ($request->header('X-Webhook-Signature')[0] ?? null) === $expected
                && $request['data']['invoice']['id'] === $delivery->payload['data']['invoice']['id'];
        });
    }

    public function test_failed_delivery_is_recorded_and_can_be_retried(): void
    {
        $this->actingAsSeededAdmin();
        Http::fakeSequence('https://hooks.example.test/failing')
            ->push(['error' => true], 500)
            ->push(['ok' => true], 200);

        $webhook = WebhookSubscription::create([
            'name' => 'Retry sink',
            'url' => 'https://hooks.example.test/failing',
            'secret' => 'retry-secret-signing-key',
            'events' => ['webhook.test'],
            'is_active' => true,
        ]);

        $this->postJson("/api/v1/admin/webhooks/{$webhook->id}/test")
            ->assertOk()
            ->assertJsonPath('message', 'Webhook test delivery queued.');

        $delivery = WebhookDelivery::where('webhook_subscription_id', $webhook->id)->sole();
        $this->assertSame(WebhookDelivery::STATUS_PENDING, $delivery->status);
        $this->assertSame(1, $delivery->attempts);
        $this->assertSame(500, $delivery->response_status);
        $this->assertNotNull($delivery->next_retry_at);

        $this->postJson("/api/v1/admin/webhooks/{$webhook->id}/deliveries/{$delivery->id}/retry")
            ->assertOk()
            ->assertJsonPath('message', 'Webhook delivery retry queued.')
            ->assertJsonPath('delivery.status', WebhookDelivery::STATUS_DELIVERED);

        $this->assertSame(2, $delivery->fresh()->attempts);
    }

    public function test_order_and_ticket_lifecycle_events_queue_matching_deliveries(): void
    {
        Http::fake([
            'https://hooks.example.test/events' => Http::response(['ok' => true], 200),
        ]);

        $admin = $this->actingAsSeededAdmin();
        $client = User::factory()->create();
        $product = $this->createProduct();
        $order = Order::create([
            'user_id' => $client->id,
            'product_id' => $product->id,
            'order_number' => Order::nextOrderNumber(),
            'total_amount' => 0,
            'status' => Order::STATUS_PENDING_SETUP,
            'billing_cycle' => 'monthly',
            'domain' => 'webhook-order.example',
        ]);

        WebhookSubscription::create([
            'name' => 'Lifecycle sink',
            'url' => 'https://hooks.example.test/events',
            'secret' => 'lifecycle-secret-signing-key',
            'events' => ['order.approved', 'ticket.created', 'ticket.replied'],
            'is_active' => true,
        ]);

        $this->postJson("/api/v1/admin/orders/{$order->id}/approve")
            ->assertOk()
            ->assertJsonPath('order.status', Order::STATUS_ACTIVE);

        Sanctum::actingAs($client);
        $ticketResponse = $this->postJson('/api/v1/client/tickets', [
            'department' => 'support',
            'subject' => 'Webhook ticket',
            'message' => 'Please notify subscribers.',
            'priority' => 'medium',
        ])
            ->assertCreated();

        $ticketId = $ticketResponse->json('ticket.id');

        $this->postJson("/api/v1/client/tickets/{$ticketId}/reply", [
            'message' => 'Adding webhook detail.',
        ])->assertOk();

        $this->assertEqualsCanonicalizing(
            ['order.approved', 'ticket.created', 'ticket.replied'],
            WebhookDelivery::pluck('event')->all(),
        );
        $this->assertSame(3, WebhookDelivery::where('status', WebhookDelivery::STATUS_DELIVERED)->count());
        $this->assertAuthenticatedAs($client);
        $this->assertNotNull($admin->id);
        $this->assertInstanceOf(Ticket::class, Ticket::findOrFail($ticketId));
    }

    public function test_openapi_document_covers_webhook_contract(): void
    {
        $document = file_get_contents(base_path('docs/openapi.yaml'));

        $this->assertIsString($document);

        foreach ([
            '/admin/webhooks:',
            '/admin/webhooks/{webhook}:',
            '/admin/webhooks/{webhook}/test:',
            '/admin/webhooks/{webhook}/deliveries/{delivery}/retry:',
        ] as $path) {
            $this->assertStringContainsString($path, $document);
        }
    }

    private function actingAsSeededAdmin(): User
    {
        $this->seed(InitialDataSeeder::class);

        $admin = User::where('email', 'admin@example.test')->firstOrFail();
        Sanctum::actingAs($admin);

        return $admin;
    }

    private function createInvoice(User $user, float $total): Invoice
    {
        return Invoice::create([
            'user_id' => $user->id,
            'status' => 'unpaid',
            'subtotal' => $total,
            'tax' => 0,
            'total' => $total,
            'currency' => 'USD',
            'due_date' => now()->addWeek()->toDateString(),
        ]);
    }

    private function createProduct(): Product
    {
        $product = Product::create([
            'name' => 'Webhook Hosting',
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
}
