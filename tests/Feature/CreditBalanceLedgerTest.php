<?php

namespace Tests\Feature;

use App\Helpers\CurrencyHelper;
use App\Models\Invoice;
use App\Models\Transaction;
use App\Models\User;
use App\Services\StripeCheckoutSessionService;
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

        $this->assertSame('40.00', (string) $client->fresh()->balance);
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

    public function test_bulk_credit_payment_debits_balance_ledger(): void
    {
        $client = User::factory()->create([
            'balance' => 60.00,
        ]);
        $firstInvoice = $this->createUnpaidInvoice($client, 20.00);
        $secondInvoice = $this->createUnpaidInvoice($client, 15.00);

        $this->actingAs($client)
            ->post(route('client.invoices.bulk-process'), [
                'invoice_ids' => "{$firstInvoice->id},{$secondInvoice->id}",
                'gateway' => 'credit',
            ])
            ->assertRedirect(route('client.invoices.index'))
            ->assertSessionHas('success', 'Invoices paid successfully using account credit.');

        $this->assertSame('25.00', (string) $client->fresh()->balance);
        $this->assertSame('paid', $firstInvoice->fresh()->status);
        $this->assertSame('paid', $secondInvoice->fresh()->status);
        $this->assertDatabaseCount('transactions', 2);
        $this->assertDatabaseHas('transactions', [
            'invoice_id' => $firstInvoice->id,
            'gateway' => 'credit',
            'amount' => 20.00,
            'status' => 'completed',
        ]);
        $this->assertDatabaseHas('transactions', [
            'invoice_id' => $secondInvoice->id,
            'gateway' => 'credit',
            'amount' => 15.00,
            'status' => 'completed',
        ]);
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
}
