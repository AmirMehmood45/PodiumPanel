<?php

namespace Tests\Feature;

use App\Events\InvoicePaid;
use App\Models\ClientService;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Product;
use App\Models\User;
use App\Services\ProvisioningService;
use App\Services\StripeCheckoutSessionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Mockery;
use Tests\TestCase;

class BulkInvoiceStripePaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_bulk_stripe_success_creates_per_invoice_transactions_and_dispatches_paid_events(): void
    {
        config(['services.stripe.secret' => 'sk_test_bulk']);

        Event::fake([InvoicePaid::class]);

        $client = User::factory()->create();
        $firstInvoice = $this->createInvoiceWithPendingService($client, 15.00);
        $secondInvoice = $this->createInvoiceWithPendingService($client, 22.50);

        $stripe = Mockery::mock(StripeCheckoutSessionService::class);
        $stripe->shouldReceive('retrieve')
            ->twice()
            ->with('cs_test_bulk', 'sk_test_bulk')
            ->andReturn((object) [
                'payment_status' => 'paid',
                'payment_intent' => 'pi_bulk_123',
                'amount_total' => 3750,
                'currency' => 'usd',
                'metadata' => (object) [
                    'bulk_invoice_ids' => "{$firstInvoice->id},{$secondInvoice->id}",
                    'user_id' => (string) $client->id,
                ],
            ]);
        $this->app->instance(StripeCheckoutSessionService::class, $stripe);

        $provisioning = Mockery::mock(ProvisioningService::class);
        $provisioning->shouldReceive('provisionAccount')->twice()->andReturnTrue();
        $this->app->instance(ProvisioningService::class, $provisioning);

        $this->actingAs($client)
            ->get(route('client.invoices.bulk-success', ['session_id' => 'cs_test_bulk']))
            ->assertRedirect(route('client.invoices.index'))
            ->assertSessionHas('success', 'Invoices paid successfully via Stripe.');

        $this->assertSame('paid', $firstInvoice->fresh()->status);
        $this->assertSame('paid', $secondInvoice->fresh()->status);
        $this->assertNotNull($firstInvoice->fresh()->paid_at);
        $this->assertNotNull($secondInvoice->fresh()->paid_at);

        $this->assertDatabaseHas('transactions', [
            'invoice_id' => $firstInvoice->id,
            'gateway' => 'stripe',
            'transaction_id' => "pi_bulk_123-invoice-{$firstInvoice->id}",
            'amount' => 15.00,
            'currency' => 'USD',
            'status' => 'completed',
        ]);
        $this->assertDatabaseHas('transactions', [
            'invoice_id' => $secondInvoice->id,
            'gateway' => 'stripe',
            'transaction_id' => "pi_bulk_123-invoice-{$secondInvoice->id}",
            'amount' => 22.50,
            'currency' => 'USD',
            'status' => 'completed',
        ]);
        $this->assertDatabaseCount('transactions', 2);

        $this->actingAs($client)
            ->get(route('client.invoices.bulk-success', ['session_id' => 'cs_test_bulk']))
            ->assertRedirect(route('client.invoices.index'))
            ->assertSessionHas('success', 'Invoices already processed.');

        $this->assertDatabaseCount('transactions', 2);
        Event::assertDispatchedTimes(InvoicePaid::class, 2);
    }

    private function createInvoiceWithPendingService(User $client, float $total): Invoice
    {
        $product = Product::create([
            'name' => 'Starter Hosting',
            'type' => 'hosting',
            'description' => 'Starter plan',
        ]);

        $service = ClientService::create([
            'user_id' => $client->id,
            'product_id' => $product->id,
            'domain' => 'example-' . str_replace('.', '-', (string) $total) . '.test',
            'status' => 'pending',
            'billing_cycle' => 'monthly',
            'recurring_amount' => $total,
            'next_due_date' => now()->addMonth()->toDateString(),
        ]);

        $invoice = Invoice::create([
            'user_id' => $client->id,
            'status' => 'unpaid',
            'subtotal' => $total,
            'tax' => 0,
            'total' => $total,
            'currency' => 'USD',
            'due_date' => now()->toDateString(),
        ]);

        InvoiceItem::create([
            'invoice_id' => $invoice->id,
            'description' => 'Starter Hosting',
            'amount' => $total,
            'tax' => 0,
            'related_service_id' => $service->id,
        ]);

        return $invoice;
    }
}
