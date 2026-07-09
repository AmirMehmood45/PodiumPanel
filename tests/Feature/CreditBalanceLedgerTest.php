<?php

namespace Tests\Feature;

use App\Helpers\CurrencyHelper;
use App\Models\ClientService;
use App\Models\Domain;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use App\Services\ProvisioningService;
use App\Services\StripeCheckoutSessionService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;

class CreditBalanceLedgerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    public function test_users_table_uses_single_balance_column_after_migrations(): void
    {
        $this->assertTrue(Schema::hasColumn('users', 'balance'));
        $this->assertFalse(Schema::hasColumn('users', 'credit_balance'));
    }

    public function test_dashboard_available_credit_uses_balance_ledger(): void
    {
        $client = User::factory()->create([
            'balance' => 42.35,
        ]);

        $this->actingAs($client)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(CurrencyHelper::format(42.35), false);
    }

    public function test_stripe_funds_success_adds_to_balance_ledger(): void
    {
        config(['services.stripe.secret' => 'sk_test_funds']);

        $client = User::factory()->create([
            'balance' => 12.50,
        ]);

        $transaction = Transaction::create([
            'user_id' => $client->id,
            'amount' => 27.50,
            'gateway' => 'stripe',
            'transaction_id' => 'fund_pending_123',
            'status' => 'pending',
            'currency' => 'USD',
        ]);

        $stripe = Mockery::mock(StripeCheckoutSessionService::class);
        $stripe->shouldReceive('retrieve')
            ->once()
            ->with('cs_test_funds', 'sk_test_funds')
            ->andReturn((object) [
                'payment_status' => 'paid',
                'payment_intent' => 'pi_fund_123',
                'amount_total' => 2750,
                'metadata' => (object) [
                    'fund_transaction_id' => $transaction->transaction_id,
                    'user_id' => (string) $client->id,
                ],
            ]);
        $this->app->instance(StripeCheckoutSessionService::class, $stripe);

        $this->actingAs($client)
            ->get(route('client.funds.success', [
                'session_id' => 'cs_test_funds',
                'txn' => $transaction->transaction_id,
            ]))
            ->assertRedirect(route('client.funds.index'))
            ->assertSessionHas('success', 'Funds added successfully!');

        $this->assertEquals(40.00, $client->fresh()->balance);
        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'transaction_id' => 'pi_fund_123',
            'status' => 'success',
        ]);
        $this->assertDatabaseHas('credit_transactions', [
            'user_id' => $client->id,
            'amount' => 27.50,
            'type' => 'add',
            'transaction_id' => 'pi_fund_123',
        ]);
    }

    public function test_bulk_credit_payment_uses_shared_paid_lifecycle(): void
    {
        $client = User::factory()->create([
            'balance' => 60.00,
        ]);
        $firstInvoice = $this->createInvoiceWithPendingService($client, 20.00);
        $secondInvoice = $this->createInvoiceWithPendingDomain($client, 15.00, 'credit-lifecycle.test');
        $originalNextDueDate = ClientService::where('user_id', $client->id)->sole()->next_due_date;

        $provisioning = Mockery::mock(ProvisioningService::class);
        $provisioning->shouldReceive('provisionAccount')
            ->once()
            ->with(Mockery::on(fn (ClientService $service): bool => $service->user_id === $client->id))
            ->andReturnTrue();
        $this->app->instance(ProvisioningService::class, $provisioning);

        $this->actingAs($client)
            ->post(route('client.invoices.bulk-process'), [
                'invoice_ids' => "{$firstInvoice->id},{$secondInvoice->id}",
                'gateway' => 'credit',
            ])
            ->assertRedirect(route('client.invoices.index'))
            ->assertSessionHas('success', 'Invoices paid successfully using account credit.');

        $this->assertEquals(25.00, $client->fresh()->balance);
        $this->assertSame('paid', $firstInvoice->fresh()->status);
        $this->assertSame('paid', $secondInvoice->fresh()->status);
        $this->assertNotNull($firstInvoice->fresh()->paid_at);
        $this->assertNotNull($secondInvoice->fresh()->paid_at);
        $service = ClientService::where('user_id', $client->id)->sole();
        $this->assertSame('active', $service->status);
        $this->assertEquals(Carbon::parse($originalNextDueDate)->addMonth()->toDateString(), \Carbon\Carbon::parse($service->next_due_date)->toDateString());
        $this->assertSame('active', Domain::where('domain_name', 'credit-lifecycle.test')->sole()->status);
        $this->assertDatabaseCount('transactions', 2);
        $this->assertDatabaseHas('transactions', [
            'invoice_id' => $firstInvoice->id,
            'user_id' => $client->id,
            'gateway' => 'credit',
            'amount' => 20.00,
            'currency' => 'USD',
            'status' => 'completed',
        ]);
        $this->assertDatabaseHas('transactions', [
            'invoice_id' => $secondInvoice->id,
            'user_id' => $client->id,
            'gateway' => 'credit',
            'amount' => 15.00,
            'currency' => 'USD',
            'status' => 'completed',
        ]);
    }

    public function test_bulk_credit_payment_rejects_duplicate_submit_without_double_debit(): void
    {
        $client = User::factory()->create([
            'balance' => 40.00,
        ]);
        $invoice = $this->createUnpaidInvoice($client, 15.00);

        $this->actingAs($client)
            ->post(route('client.invoices.bulk-process'), [
                'invoice_ids' => (string) $invoice->id,
                'gateway' => 'credit',
            ])
            ->assertRedirect(route('client.invoices.index'))
            ->assertSessionHas('success', 'Invoices paid successfully using account credit.');

        $this->actingAs($client)
            ->post(route('client.invoices.bulk-process'), [
                'invoice_ids' => (string) $invoice->id,
                'gateway' => 'credit',
            ])
            ->assertRedirect(route('client.invoices.index'))
            ->assertSessionHas('error', 'No valid unpaid invoices selected.');

        $this->assertEquals(25.00, $client->fresh()->balance);
        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertDatabaseCount('transactions', 1);
    }

    public function test_bulk_credit_payment_rejects_insufficient_balance_without_payment_side_effects(): void
    {
        $client = User::factory()->create([
            'balance' => 10.00,
        ]);
        $invoice = $this->createUnpaidInvoice($client, 15.00);

        $this->actingAs($client)
            ->post(route('client.invoices.bulk-process'), [
                'invoice_ids' => (string) $invoice->id,
                'gateway' => 'credit',
            ])
            ->assertRedirect()
            ->assertSessionHas('error', 'Insufficient account balance.');

        $this->assertEquals(10.00, $client->fresh()->balance);
        $this->assertSame('unpaid', $invoice->fresh()->status);
        $this->assertDatabaseCount('transactions', 0);
    }

    private function createUnpaidInvoice(User $client, float $total): Invoice
    {
        return Invoice::create([
            'user_id' => $client->id,
            'status' => 'unpaid',
            'subtotal' => $total,
            'tax' => 0,
            'total' => $total,
            'currency' => 'USD',
            'due_date' => now()->toDateString(),
        ]);
    }

    private function createInvoiceWithPendingService(User $client, float $total): Invoice
    {
        $product = Product::create([
            'name' => 'Credit Hosting',
            'type' => 'hosting',
            'description' => 'Credit-paid hosting',
            'pricing_type' => 'recurring',
            'require_domain' => false,
            'auto_setup' => 'payment',
            'is_active' => true,
        ]);

        $service = ClientService::create([
            'user_id' => $client->id,
            'product_id' => $product->id,
            'domain' => 'credit-hosting.test',
            'status' => 'pending',
            'billing_cycle' => 'monthly',
            'recurring_amount' => $total,
            'next_due_date' => now()->addMonth()->toDateString(),
        ]);

        $invoice = $this->createUnpaidInvoice($client, $total);

        InvoiceItem::create([
            'invoice_id' => $invoice->id,
            'description' => 'Credit Hosting',
            'amount' => $total,
            'tax' => 0,
            'related_service_id' => $service->id,
        ]);

        return $invoice;
    }

    private function createInvoiceWithPendingDomain(User $client, float $total, string $domainName): Invoice
    {
        Domain::create([
            'user_id' => $client->id,
            'domain_name' => $domainName,
            'status' => 'pending',
            'recurring_amount' => $total,
        ]);

        $invoice = $this->createUnpaidInvoice($client, $total);

        InvoiceItem::create([
            'invoice_id' => $invoice->id,
            'description' => "Domain Registration - {$domainName} (1 Year/s)",
            'amount' => $total,
            'tax' => 0,
        ]);

        return $invoice;
    }
}
