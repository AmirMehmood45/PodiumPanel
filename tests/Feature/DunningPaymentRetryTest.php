<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\PaymentMethod;
use App\Models\User;
use App\Services\DunningPaymentRetryService;
use App\Services\StoredPaymentChargeResult;
use App\Services\StripeStoredPaymentService;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Mockery;
use Carbon\Carbon;

class DunningPaymentRetryTest extends TestCase
{
    use RefreshDatabase;

    public function test_dunning_retries_payments_at_3_5_7_days_before_suspension()
    {
        $user = User::factory()->create();

        $paymentMethod = PaymentMethod::create([
            'user_id' => $user->id,
            'gateway' => 'stripe',
            'token' => 'pm_12345',
            'is_default' => true,
        ]);

        // Suspension happens at due_date + 3 days.
        // 3 days before suspension = due_date (now)
        // 5 days before suspension = due_date - 2 (due in 2 days)
        // 7 days before suspension = due_date - 4 (due in 4 days)

        $invoice3Days = Invoice::create([
            'user_id' => $user->id,
            'status' => 'unpaid',
            'subtotal' => 10.00,
            'tax' => 0,
            'total' => 10.00,
            'due_date' => Carbon::now()->toDateString(), // 3 days before suspension
        ]);

        $invoice5Days = Invoice::create([
            'user_id' => $user->id,
            'status' => 'unpaid',
            'subtotal' => 10.00,
            'tax' => 0,
            'total' => 10.00,
            'due_date' => Carbon::now()->addDays(2)->toDateString(), // 5 days before suspension
        ]);

        $invoice7Days = Invoice::create([
            'user_id' => $user->id,
            'status' => 'unpaid',
            'subtotal' => 10.00,
            'tax' => 0,
            'total' => 10.00,
            'due_date' => Carbon::now()->addDays(4)->toDateString(), // 7 days before suspension
        ]);

        $invoiceNotTarget = Invoice::create([
            'user_id' => $user->id,
            'status' => 'unpaid',
            'subtotal' => 10.00,
            'tax' => 0,
            'total' => 10.00,
            'due_date' => Carbon::now()->addDays(1)->toDateString(), // Not a dunning target date
        ]);

        $stripeMock = Mockery::mock(StripeStoredPaymentService::class);
        $stripeMock->shouldReceive('chargeInvoice')
            ->times(3)
            ->andReturnUsing(function () {
                static $i = 0;
                $i++;
                return StoredPaymentChargeResult::success('txn_123_' . $i, 10.00, 'USD');
            });

        $this->app->instance(StripeStoredPaymentService::class, $stripeMock);

        // Ensure config has secret so logic doesn't fail
        config(['services.stripe.secret' => 'sk_test_123']);

        $this->artisan('billing:retry-failed-payments')->assertSuccessful();

        $this->assertEquals('paid', $invoice3Days->fresh()->status);
        $this->assertEquals('paid', $invoice5Days->fresh()->status);
        $this->assertEquals('paid', $invoice7Days->fresh()->status);
        $this->assertEquals('unpaid', $invoiceNotTarget->fresh()->status);
    }
}
