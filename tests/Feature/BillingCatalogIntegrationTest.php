<?php

namespace Tests\Feature;

use App\Models\ClientService;
use App\Models\Coupon;
use App\Models\Invoice;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\ProductPricing;
use App\Models\Transaction;
use App\Models\TaxRule;
use App\Models\User;
use App\Services\ProvisioningService;
use App\Services\StoredPaymentChargeResult;
use App\Services\StripeStoredPaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class BillingCatalogIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_service_order_applies_active_coupon_and_tax_rules_to_invoice(): void
    {
        $user = User::factory()->create();
        $product = $this->createRecurringProduct('Managed Hosting', 100, 20);

        TaxRule::create([
            'name' => 'Global VAT',
            'country' => 'ALL',
            'tax_rate' => 10,
            'is_active' => true,
        ]);

        $coupon = Coupon::create([
            'code' => 'SAVE10',
            'type' => 'percentage',
            'value' => 10,
            'is_active' => true,
            'applies_to_products' => [$product->id],
        ]);

        $response = $this->actingAs($user)->post(route('client.services.store'), [
            'product_id' => $product->id,
            'domain' => 'example.test',
            'billing_cycle' => 'monthly',
            'coupon_code' => 'save10',
        ]);

        $invoice = Invoice::with('items')->sole();

        $response->assertRedirect(route('client.invoices.show', $invoice));
        $this->assertEquals(120, $invoice->subtotal);
        $this->assertEquals(10.80, $invoice->tax);
        $this->assertEquals(118.80, $invoice->total);
        $this->assertSame(1, $coupon->fresh()->uses);

        $this->assertDatabaseHas('invoice_items', [
            'invoice_id' => $invoice->id,
            'description' => 'Discount (SAVE10)',
            'amount' => -12,
        ]);
    }

    public function test_daily_renewal_invoices_apply_active_tax_rules(): void
    {
        TaxRule::create([
            'name' => 'Global GST',
            'country' => null,
            'tax_rate' => 8.25,
            'is_active' => true,
        ]);

        $service = $this->createBillableService([
            'recurring_amount' => 40,
            'next_due_date' => now()->addDays(10)->toDateString(),
        ]);

        $this->app->instance(ProvisioningService::class, Mockery::mock(ProvisioningService::class));

        $this->artisan('whmcs:daily')
            ->expectsOutputToContain('Generated Invoice #')
            ->assertExitCode(0);

        $invoice = Invoice::query()->sole();

        $this->assertSame($service->user_id, $invoice->user_id);
        $this->assertEquals(40, $invoice->subtotal);
        $this->assertEquals(3.30, $invoice->tax);
        $this->assertEquals(43.30, $invoice->total);
    }

    public function test_daily_auto_capture_requires_successful_stored_payment_charge(): void
    {
        $userWithoutToken = User::factory()->create(['stripe_id' => 'cus_without_token']);
        $invoiceWithoutToken = $this->createDueInvoice($userWithoutToken, 25);

        $userWithToken = User::factory()->create();
        $invoiceWithToken = $this->createDueInvoice($userWithToken, 30);

        PaymentMethod::create([
            'user_id' => $userWithToken->id,
            'gateway' => 'stripe',
            'token' => 'pm_card_visa',
            'last4' => '4242',
            'is_default' => true,
        ]);

        config(['services.stripe.secret' => 'sk_test_auto_capture']);

        $stripe = Mockery::mock(StripeStoredPaymentService::class);
        $stripe->shouldReceive('chargeInvoice')
            ->once()
            ->with(
                Mockery::on(fn (Invoice $invoice) => $invoice->is($invoiceWithToken)),
                Mockery::on(fn (PaymentMethod $method) => $method->token === 'pm_card_visa'),
                'sk_test_auto_capture',
            )
            ->andReturn(StoredPaymentChargeResult::failure('card declined'));

        $this->app->instance(StripeStoredPaymentService::class, $stripe);
        $this->app->instance(ProvisioningService::class, Mockery::mock(ProvisioningService::class));

        $this->artisan('whmcs:daily')
            ->expectsOutputToContain("Failed to auto-capture Invoice #{$invoiceWithToken->id}: card declined")
            ->assertExitCode(0);

        $this->assertSame('unpaid', $invoiceWithoutToken->fresh()->status);
        $this->assertSame('unpaid', $invoiceWithToken->fresh()->status);
        $this->assertDatabaseMissing('transactions', [
            'invoice_id' => $invoiceWithToken->id,
        ]);
    }

    public function test_daily_auto_capture_records_verified_stripe_payment_intent(): void
    {
        $user = User::factory()->create(['stripe_id' => 'cus_auto_capture']);
        $invoice = $this->createDueInvoice($user, 30);

        PaymentMethod::create([
            'user_id' => $user->id,
            'gateway' => 'stripe',
            'token' => 'pm_card_visa',
            'last4' => '4242',
            'is_default' => true,
        ]);

        config(['services.stripe.secret' => 'sk_test_auto_capture']);

        $stripe = Mockery::mock(StripeStoredPaymentService::class);
        $stripe->shouldReceive('chargeInvoice')
            ->once()
            ->andReturn(StoredPaymentChargeResult::success('pi_auto_capture_123', 30, 'USD'));

        $this->app->instance(StripeStoredPaymentService::class, $stripe);
        $this->app->instance(ProvisioningService::class, Mockery::mock(ProvisioningService::class));

        $this->artisan('whmcs:daily')
            ->expectsOutputToContain("Auto-Captured Payment for Invoice #{$invoice->id}")
            ->assertExitCode(0);

        $this->assertSame('paid', $invoice->fresh()->status);

        $this->assertDatabaseHas('transactions', [
            'invoice_id' => $invoice->id,
            'gateway' => 'stripe',
            'transaction_id' => 'pi_auto_capture_123',
            'amount' => 30,
            'currency' => 'USD',
            'status' => 'completed',
        ]);
    }

    public function test_daily_auto_capture_rejects_duplicate_gateway_transaction_id(): void
    {
        $user = User::factory()->create(['stripe_id' => 'cus_duplicate_auto_capture']);
        $invoice = $this->createDueInvoice($user, 30);

        PaymentMethod::create([
            'user_id' => $user->id,
            'gateway' => 'stripe',
            'token' => 'pm_card_visa',
            'last4' => '4242',
            'is_default' => true,
        ]);

        Transaction::create([
            'user_id' => $user->id,
            'invoice_id' => null,
            'gateway' => 'stripe',
            'transaction_id' => 'pi_duplicate_auto_capture',
            'amount' => 30,
            'currency' => 'USD',
            'status' => 'completed',
        ]);

        config(['services.stripe.secret' => 'sk_test_auto_capture']);

        $stripe = Mockery::mock(StripeStoredPaymentService::class);
        $stripe->shouldReceive('chargeInvoice')
            ->once()
            ->andReturn(StoredPaymentChargeResult::success('pi_duplicate_auto_capture', 30, 'USD'));

        $this->app->instance(StripeStoredPaymentService::class, $stripe);
        $this->app->instance(ProvisioningService::class, Mockery::mock(ProvisioningService::class));

        $this->artisan('whmcs:daily')
            ->expectsOutputToContain("Failed to auto-capture Invoice #{$invoice->id}: verified payment completion was rejected")
            ->assertExitCode(0);

        $this->assertSame('unpaid', $invoice->fresh()->status);
        $this->assertSame(1, Transaction::where('transaction_id', 'pi_duplicate_auto_capture')->count());
        $this->assertDatabaseMissing('transactions', [
            'invoice_id' => $invoice->id,
            'transaction_id' => 'pi_duplicate_auto_capture',
        ]);
    }

    private function createRecurringProduct(string $name, float $monthly, float $setupFee = 0): Product
    {
        $product = Product::create([
            'name' => $name,
            'type' => 'hosting',
            'description' => $name,
            'pricing_type' => 'recurring',
            'require_domain' => false,
            'auto_setup' => 'payment',
            'is_active' => true,
        ]);

        ProductPricing::create([
            'product_id' => $product->id,
            'currency_code' => 'USD',
            'setup_fee' => $setupFee,
            'monthly' => $monthly,
        ]);

        return $product;
    }

    private function createBillableService(array $attributes = []): ClientService
    {
        $user = User::factory()->create();
        $product = $this->createRecurringProduct('Starter Hosting', 10);

        return ClientService::create(array_merge([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'domain' => 'example.test',
            'status' => 'active',
            'billing_cycle' => 'monthly',
            'recurring_amount' => 10,
            'next_due_date' => now()->addDays(10)->toDateString(),
        ], $attributes));
    }

    private function createDueInvoice(User $user, float $total): Invoice
    {
        return Invoice::create([
            'user_id' => $user->id,
            'status' => 'unpaid',
            'subtotal' => $total,
            'tax' => 0,
            'total' => $total,
            'currency' => 'USD',
            'due_date' => now()->toDateString(),
        ]);
    }
}
