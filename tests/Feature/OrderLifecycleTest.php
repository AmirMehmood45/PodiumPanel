<?php

namespace Tests\Feature;

use App\Models\ClientService;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductPricing;
use App\Models\User;
use App\Services\FraudProtectionService;
use App\Services\InvoicePaymentCompletionService;
use App\Services\ProvisioningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Mockery;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class OrderLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_paid_service_order_creates_order_links_and_views(): void
    {
        $client = User::factory()->create();
        $admin = $this->admin();
        $product = $this->recurringProduct();

        $response = $this->actingAs($client)->post(route('client.services.store'), [
            'product_id' => $product->id,
            'domain' => 'order-flow.test',
            'billing_cycle' => 'monthly',
        ]);

        $order = Order::with(['service', 'invoice'])->sole();
        $invoice = Invoice::sole();
        $service = ClientService::sole();

        $response->assertRedirect(route('client.invoices.show', $invoice));
        $this->assertSame(Order::STATUS_PENDING_PAYMENT, $order->status);
        $this->assertTrue($order->service->is($service));
        $this->assertTrue($order->invoice->is($invoice));
        $this->assertSame('order-flow.test', $order->domain);

        $this->actingAs($client)
            ->get(route('client.orders.show', $order))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('Pending payment');

        $this->actingAs($admin)
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee(route('admin.invoices.show', $invoice), false)
            ->assertSee(route('admin.services.show', $service), false);
    }

    public function test_admin_can_approve_fraud_review_order_into_invoice_linked_order(): void
    {
        $client = User::factory()->create();
        $admin = $this->admin();
        $product = $this->recurringProduct();

        $this->app->instance(FraudProtectionService::class, new class extends FraudProtectionService {
            public function checkFraud(Request $request, User $user): array
            {
                return [
                    'is_fraud' => false,
                    'requires_review' => true,
                    'reason' => 'MaxMind unavailable. Manual review required.',
                    'policy' => 'manual_review',
                ];
            }
        });

        $this->actingAs($client)->post(route('client.services.store'), [
            'product_id' => $product->id,
            'domain' => 'review-order.test',
            'billing_cycle' => 'monthly',
        ]);

        $heldOrder = Order::sole();
        $this->assertSame(Order::STATUS_PENDING_REVIEW, $heldOrder->status);
        $this->assertSame(0, ClientService::count());
        $this->assertSame(0, Invoice::count());

        $this->actingAs($admin)
            ->post(route('admin.orders.approve', $heldOrder))
            ->assertRedirect()
            ->assertSessionHas('status', 'Order approved successfully.');

        $approved = $heldOrder->fresh(['service', 'invoice']);
        $this->assertSame(Order::STATUS_PENDING_PAYMENT, $approved->status);
        $this->assertNotNull($approved->client_service_id);
        $this->assertNotNull($approved->invoice_id);
        $this->assertSame($admin->id, $approved->reviewed_by_id);
    }

    public function test_commercial_order_workflow_scopes_client_views_and_exposes_staff_operations(): void
    {
        $client = User::factory()->create();
        $otherClient = User::factory()->create();
        $admin = $this->admin();
        $product = $this->recurringProduct();

        $this->actingAs($client)->post(route('client.services.store'), [
            'product_id' => $product->id,
            'domain' => 'commercial-order.test',
            'billing_cycle' => 'monthly',
        ]);

        $clientOrder = Order::with(['service', 'invoice'])->sole();
        $otherOrder = Order::create([
            'order_number' => Order::nextOrderNumber(),
            'user_id' => $otherClient->id,
            'product_id' => $product->id,
            'status' => Order::STATUS_ACTIVE,
            'total_amount' => 0,
            'billing_cycle' => 'monthly',
            'domain' => 'other-order.test',
            'ip_address' => '127.0.0.1',
        ]);

        $this->actingAs($client)
            ->get(route('client.orders.index'))
            ->assertOk()
            ->assertSee($clientOrder->order_number)
            ->assertSee(route('client.orders.show', $clientOrder), false)
            ->assertDontSee($otherOrder->order_number);

        $this->actingAs($client)
            ->get(route('client.orders.show', $otherOrder))
            ->assertNotFound();

        $this->actingAs($admin)
            ->get(route('admin.orders.index', [
                'status' => Order::STATUS_PENDING_PAYMENT,
                'search' => 'commercial-order.test',
            ]))
            ->assertOk()
            ->assertSee($clientOrder->order_number)
            ->assertSee(route('admin.orders.show', $clientOrder), false)
            ->assertDontSee($otherOrder->order_number);

        $this->app->instance(FraudProtectionService::class, new class extends FraudProtectionService {
            public function checkFraud(Request $request, User $user): array
            {
                return [
                    'is_fraud' => false,
                    'requires_review' => true,
                    'reason' => 'Commercial acceptance fraud review.',
                    'policy' => 'manual_review',
                ];
            }
        });

        $this->actingAs($client)->post(route('client.services.store'), [
            'product_id' => $product->id,
            'domain' => 'review-commercial-order.test',
            'billing_cycle' => 'monthly',
        ]);

        $reviewOrder = Order::where('status', Order::STATUS_PENDING_REVIEW)->sole();

        $this->actingAs($admin)
            ->get(route('admin.orders.show', $reviewOrder))
            ->assertOk()
            ->assertSee('Commercial acceptance fraud review.')
            ->assertSee(route('admin.orders.approve', $reviewOrder), false)
            ->assertSee(route('admin.orders.cancel', $reviewOrder), false)
            ->assertSee('None');

        $this->actingAs($admin)
            ->post(route('admin.orders.approve', $reviewOrder))
            ->assertRedirect()
            ->assertSessionHas('status', 'Order approved successfully.');

        $approved = $reviewOrder->fresh(['service', 'invoice']);
        $this->assertSame(Order::STATUS_PENDING_PAYMENT, $approved->status);
        $this->assertNotNull($approved->client_service_id);
        $this->assertNotNull($approved->invoice_id);
    }

    public function test_admin_cancel_closes_pending_order_invoice_and_service(): void
    {
        $client = User::factory()->create();
        $admin = $this->admin();
        $product = $this->recurringProduct();

        $this->actingAs($client)->post(route('client.services.store'), [
            'product_id' => $product->id,
            'domain' => 'cancel-order.test',
            'billing_cycle' => 'monthly',
        ]);

        $order = Order::with(['service', 'invoice'])->sole();

        $this->actingAs($admin)
            ->post(route('admin.orders.cancel', $order))
            ->assertRedirect()
            ->assertSessionHas('status', 'Order cancelled successfully.');

        $this->assertSame(Order::STATUS_CANCELLED, $order->fresh()->status);
        $this->assertSame('cancelled', $order->invoice->fresh()->status);
        $this->assertSame('cancelled', $order->service->fresh()->status);
    }

    public function test_paid_invoice_updates_linked_order_after_successful_provisioning(): void
    {
        $client = User::factory()->create();
        $product = $this->recurringProduct();

        $this->actingAs($client)->post(route('client.services.store'), [
            'product_id' => $product->id,
            'domain' => 'paid-order.test',
            'billing_cycle' => 'monthly',
        ]);

        $order = Order::with(['service', 'invoice'])->sole();

        $provisioning = Mockery::mock(ProvisioningService::class);
        $provisioning->shouldReceive('provisionAccount')
            ->once()
            ->with(Mockery::on(fn (ClientService $service): bool => $service->is($order->service)))
            ->andReturnTrue();
        $this->app->instance(ProvisioningService::class, $provisioning);

        $completed = app(InvoicePaymentCompletionService::class)
            ->recordVerifiedPayment($order->invoice, 'stripe', 'pi_order_paid');

        $this->assertTrue($completed);
        $this->assertSame('active', $order->service->fresh()->status);
        $this->assertSame(Order::STATUS_ACTIVE, $order->fresh()->status);
    }

    private function recurringProduct(): Product
    {
        $product = Product::create([
            'name' => 'Order Hosting',
            'type' => 'hosting',
            'description' => 'Order lifecycle plan',
            'pricing_type' => 'recurring',
            'require_domain' => false,
            'auto_setup' => 'payment',
            'is_active' => true,
        ]);

        ProductPricing::create([
            'product_id' => $product->id,
            'currency_code' => 'USD',
            'setup_fee' => 5,
            'monthly' => 25,
        ]);

        return $product;
    }

    private function admin(): User
    {
        $admin = User::factory()->create();
        Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $admin->assignRole('super-admin');

        return $admin;
    }
}
