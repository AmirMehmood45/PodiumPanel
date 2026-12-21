<?php

namespace Tests\Feature;

use App\Models\ClientService;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\User;
use App\Services\ProvisioningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class ClientInvoicePaymentStartTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_pay_route_does_not_mark_unverified_invoice_paid(): void
    {
        $client = User::factory()->create();
        $invoice = $this->createUnpaidInvoice($client);
        $service = $this->createPendingServiceForInvoice($client, $invoice);

        $provisioning = Mockery::mock(ProvisioningService::class);
        $provisioning->shouldNotReceive('provisionAccount');
        $this->app->instance(ProvisioningService::class, $provisioning);

        $this->actingAs($client)
            ->from(route('client.invoices.show', $invoice))
            ->post(route('client.invoices.pay', $invoice), ['gateway' => 'stripe'])
            ->assertRedirect(route('client.invoices.show', $invoice))
            ->assertSessionHas('error');

        $invoice = $invoice->fresh();

        $this->assertSame('unpaid', $invoice->status);
        $this->assertNull($invoice->paid_at);
        $this->assertSame('pending', $service->fresh()->status);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_client_cannot_start_payment_for_another_clients_invoice(): void
    {
        $owner = User::factory()->create();
        $otherClient = User::factory()->create();
        $invoice = $this->createUnpaidInvoice($owner);

        $this->actingAs($otherClient)
            ->post(route('client.invoices.pay', $invoice), ['gateway' => 'stripe'])
            ->assertForbidden();

        $this->assertSame('unpaid', $invoice->fresh()->status);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_client_pay_route_rejects_paid_invoice_without_new_transaction(): void
    {
        $client = User::factory()->create();
        $invoice = Invoice::create([
            'user_id' => $client->id,
            'status' => 'paid',
            'subtotal' => 25,
            'tax' => 0,
            'total' => 25,
            'currency' => 'USD',
            'due_date' => now()->toDateString(),
            'paid_at' => now(),
        ]);

        $this->actingAs($client)
            ->from(route('client.invoices.show', $invoice))
            ->post(route('client.invoices.pay', $invoice), ['gateway' => 'paypal'])
            ->assertRedirect(route('client.invoices.show', $invoice))
            ->assertSessionHas('error', 'This invoice is already paid.');

        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_easypaisa_is_rejected_as_unsupported_gateway_without_mutation(): void
    {
        $client = User::factory()->create();
        $invoice = $this->createUnpaidInvoice($client);

        $this->actingAs($client)
            ->from(route('client.invoices.show', $invoice))
            ->post(route('client.invoices.pay', $invoice), ['gateway' => 'easypaisa'])
            ->assertRedirect(route('client.invoices.show', $invoice))
            ->assertSessionHasErrors('gateway');

        $this->assertSame('unpaid', $invoice->fresh()->status);
        $this->assertNull($invoice->fresh()->paid_at);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_invoice_payment_ui_filters_unsupported_saved_easypaisa_methods(): void
    {
        $client = User::factory()->create();
        $invoice = $this->createUnpaidInvoice($client);

        PaymentMethod::create([
            'user_id' => $client->id,
            'gateway' => 'easypaisa',
            'token' => 'ep_stale_token',
            'last4' => '1234',
            'is_default' => true,
        ]);

        PaymentMethod::create([
            'user_id' => $client->id,
            'gateway' => 'stripe',
            'token' => 'pm_valid_token',
            'last4' => '4242',
            'is_default' => false,
        ]);

        $this->actingAs($client)
            ->get(route('client.invoices.show', $invoice))
            ->assertOk()
            ->assertDontSee('EASYPAISA')
            ->assertSee('STRIPE');
    }

    private function createUnpaidInvoice(User $client): Invoice
    {
        return Invoice::create([
            'user_id' => $client->id,
            'status' => 'unpaid',
            'subtotal' => 25,
            'tax' => 0,
            'total' => 25,
            'currency' => 'USD',
            'due_date' => now()->toDateString(),
        ]);
    }

    private function createPendingServiceForInvoice(User $client, Invoice $invoice): ClientService
    {
        $product = Product::create([
            'name' => 'Starter Hosting',
            'type' => 'hosting',
            'description' => 'Starter plan',
        ]);

        $service = ClientService::create([
            'user_id' => $client->id,
            'product_id' => $product->id,
            'domain' => 'example.test',
            'status' => 'pending',
            'billing_cycle' => 'monthly',
            'recurring_amount' => 25,
            'next_due_date' => now()->addMonth()->toDateString(),
        ]);

        InvoiceItem::create([
            'invoice_id' => $invoice->id,
            'description' => 'Starter Hosting',
            'amount' => 25,
            'tax' => 0,
            'related_service_id' => $service->id,
        ]);

        return $service;
    }
}
