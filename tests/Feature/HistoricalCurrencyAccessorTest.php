<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Product;
use App\Models\ProductPricing;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HistoricalCurrencyAccessorTest extends TestCase
{
    use RefreshDatabase;

    public function test_stored_historical_currency_is_not_overridden_by_current_setting(): void
    {
        Setting::create([
            'key' => 'currency_code',
            'value' => 'PKR',
            'group' => 'billing',
        ]);

        $user = User::factory()->create();
        $invoice = Invoice::create([
            'user_id' => $user->id,
            'status' => 'unpaid',
            'subtotal' => 25,
            'tax' => 0,
            'total' => 25,
            'currency' => 'USD',
            'due_date' => now()->toDateString(),
        ]);

        $transaction = Transaction::create([
            'invoice_id' => $invoice->id,
            'gateway' => 'stripe',
            'transaction_id' => 'txn_usd_historical',
            'amount' => 25,
            'currency' => 'USD',
            'status' => 'completed',
        ]);

        $product = Product::create([
            'name' => 'Starter Hosting',
            'type' => 'hosting',
            'description' => 'Starter plan',
        ]);

        $pricing = ProductPricing::create([
            'product_id' => $product->id,
            'currency_code' => 'USD',
            'monthly' => 25,
        ]);

        $this->assertSame('USD', $invoice->fresh()->currency);
        $this->assertSame('USD', $transaction->fresh()->currency);
        $this->assertSame('USD', $pricing->fresh()->currency_code);
    }
}
