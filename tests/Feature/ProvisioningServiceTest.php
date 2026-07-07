<?php

namespace Tests\Feature;

use App\Models\ClientService;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Product;
use App\Models\User;
use App\Services\InvoicePaymentCompletionService;
use App\Services\ProvisioningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class ProvisioningServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_verified_invoice_payment_provisions_pending_service_via_adapter(): void
    {
        $user = User::factory()->create();
        $product = Product::create([
            'name' => 'Starter Hosting',
            'type' => 'hosting',
            'description' => 'Starter plan',
        ]);

        $service = ClientService::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'domain' => 'example.test',
            'status' => 'pending',
            'billing_cycle' => 'monthly',
            'recurring_amount' => 10,
            'next_due_date' => now()->addMonth()->toDateString(),
        ]);

        $invoice = Invoice::create([
            'user_id' => $user->id,
            'status' => 'unpaid',
            'subtotal' => 10,
            'tax' => 0,
            'total' => 10,
            'currency' => 'USD',
            'due_date' => now()->toDateString(),
        ]);

        InvoiceItem::create([
            'invoice_id' => $invoice->id,
            'description' => 'Starter Hosting',
            'amount' => 10,
            'tax' => 0,
            'related_service_id' => $service->id,
        ]);

        $provisioning = Mockery::mock(ProvisioningService::class);
        $provisioning->shouldReceive('provisionAccount')
            ->once()
            ->with(Mockery::on(fn (ClientService $value) => $value->is($service)))
            ->andReturnTrue();

        $this->app->instance(ProvisioningService::class, $provisioning);

        $completed = app(InvoicePaymentCompletionService::class)
            ->recordVerifiedPayment($invoice, 'stripe', 'txn_verified_123');

        $this->assertTrue($completed);
        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertSame('active', $service->fresh()->status);
        $this->assertDatabaseHas('transactions', [
            'invoice_id' => $invoice->id,
            'gateway' => 'stripe',
            'amount' => 10,
            'status' => 'completed',
        ]);
    }

    public function test_verified_payment_completion_is_idempotent_for_duplicate_transaction(): void
    {
        $user = User::factory()->create();
        $invoice = Invoice::create([
            'user_id' => $user->id,
            'status' => 'unpaid',
            'subtotal' => 10,
            'tax' => 0,
            'total' => 10,
            'currency' => 'USD',
            'due_date' => now()->toDateString(),
        ]);

        $provisioning = Mockery::mock(ProvisioningService::class);
        $provisioning->shouldNotReceive('provisionAccount');

        $this->app->instance(ProvisioningService::class, $provisioning);

        $service = app(InvoicePaymentCompletionService::class);

        $this->assertTrue($service->recordVerifiedPayment($invoice, 'stripe', 'txn_duplicate_safe'));
        $this->assertFalse($service->recordVerifiedPayment($invoice->fresh(), 'stripe', 'txn_duplicate_safe'));

        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertDatabaseCount('transactions', 1);
        $this->assertDatabaseHas('transactions', [
            'invoice_id' => $invoice->id,
            'transaction_id' => 'txn_duplicate_safe',
            'status' => 'completed',
        ]);
    }

    public function test_verified_invoice_payment_records_module_action_when_provisioning_fails(): void
    {
        $user = User::factory()->create();
        $product = Product::create([
            'name' => 'Starter Hosting',
            'type' => 'hosting',
            'description' => 'Starter plan',
        ]);

        $service = ClientService::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'domain' => 'example.test',
            'status' => 'pending',
            'billing_cycle' => 'monthly',
            'recurring_amount' => 10,
            'next_due_date' => now()->addMonth()->toDateString(),
        ]);

        $invoice = Invoice::create([
            'user_id' => $user->id,
            'status' => 'unpaid',
            'subtotal' => 10,
            'tax' => 0,
            'total' => 10,
            'currency' => 'USD',
            'due_date' => now()->toDateString(),
        ]);

        InvoiceItem::create([
            'invoice_id' => $invoice->id,
            'description' => 'Starter Hosting',
            'amount' => 10,
            'tax' => 0,
            'related_service_id' => $service->id,
        ]);

        $provisioning = Mockery::mock(ProvisioningService::class);
        $provisioning->shouldReceive('provisionAccount')
            ->twice()
            ->andReturnFalse();

        $this->app->instance(ProvisioningService::class, $provisioning);

        $completed = app(InvoicePaymentCompletionService::class)
            ->recordVerifiedPayment($invoice, 'stripe', 'txn_failed_provision');

        $this->assertTrue($completed);
        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertSame('pending', $service->fresh()->status);
        $this->assertDatabaseHas('module_actions', [
            'client_service_id' => $service->id,
            'action' => 'provision',
            'status' => 'failed',
            'last_error' => 'Provisioning service returned false',
        ]);
    }

    public function test_partial_verified_payment_does_not_provision_until_invoice_is_settled(): void
    {
        $user = User::factory()->create();
        $product = Product::create([
            'name' => 'Partial Hosting',
            'type' => 'hosting',
            'description' => 'Partial plan',
        ]);

        $service = ClientService::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'domain' => 'partial.example.test',
            'status' => 'pending',
            'billing_cycle' => 'monthly',
            'recurring_amount' => 20,
            'next_due_date' => now()->addMonth()->toDateString(),
        ]);

        $invoice = Invoice::create([
            'user_id' => $user->id,
            'status' => 'unpaid',
            'subtotal' => 20,
            'tax' => 0,
            'total' => 20,
            'currency' => 'USD',
            'due_date' => now()->toDateString(),
        ]);

        InvoiceItem::create([
            'invoice_id' => $invoice->id,
            'description' => 'Partial Hosting',
            'amount' => 20,
            'tax' => 0,
            'related_service_id' => $service->id,
        ]);

        $provisioning = Mockery::mock(ProvisioningService::class);
        $provisioning->shouldReceive('provisionAccount')
            ->once()
            ->with(Mockery::on(fn (ClientService $value) => $value->is($service)))
            ->andReturnTrue();

        $this->app->instance(ProvisioningService::class, $provisioning);
        $payments = app(InvoicePaymentCompletionService::class);

        $this->assertTrue($payments->recordVerifiedPayment($invoice, 'stripe', 'txn_partial_001', 8.00));
        $this->assertSame('unpaid', $invoice->fresh()->status);
        $this->assertNull($invoice->fresh()->paid_at);
        $this->assertSame('pending', $service->fresh()->status);
        $this->assertSame(8.00, $invoice->fresh()->paidAmount());
        $this->assertSame(12.00, $invoice->fresh()->balanceDue());

        $this->assertTrue($payments->recordVerifiedPayment($invoice->fresh(), 'stripe', 'txn_partial_002', 12.00));
        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertNotNull($invoice->fresh()->paid_at);
        $this->assertSame('active', $service->fresh()->status);
    }
}
