<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\PaymentMethod;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class DunningPaymentRetryService
{
    public function __construct(
        private readonly StripeStoredPaymentService $stripeService
    ) {
    }

    public function processRetries(): void
    {
        // "3, 5, and 7 days before marking for suspension"
        // Suspension happens 3 days AFTER due date ($suspensionDate = Carbon::now()->subDays(3)).
        // So the suspension date is due_date + 3 days.
        // 3 days BEFORE suspension = due_date.
        // 5 days BEFORE suspension = due_date - 2 days.
        // 7 days BEFORE suspension = due_date - 4 days.

        $suspensionOffset = 3; // suspension happens due_date + 3 days
        $retryOffsetsBeforeSuspension = [3, 5, 7];

        $targetDates = collect($retryOffsetsBeforeSuspension)->map(function ($days) use ($suspensionOffset) {
            // If suspension is due_date + 3, and we want $days before suspension:
            // due_date + 3 - $days = due_date - ($days - 3)
            // e.g., 3 days before -> due_date + 0 (today)
            // e.g., 5 days before -> due_date - 2 (in 2 days)
            // e.g., 7 days before -> due_date - 4 (in 4 days)

            $offset = $days - $suspensionOffset;

            return [
                'days' => $days,
                'date' => Carbon::now()->addDays($offset)->toDateString()
            ];
        });

        foreach ($targetDates as $target) {
            $invoices = Invoice::with(['user.paymentMethods'])
                ->where('status', 'unpaid')
                ->whereDate('due_date', $target['date'])
                ->lazyById(100);

            foreach ($invoices as $invoice) {
                if (!$invoice->user) continue;

                $defaultMethod = $invoice->user->paymentMethods->firstWhere('is_default', true)
                    ?? $invoice->user->paymentMethods->first();

                if (!$defaultMethod) continue;

                // Currently only Stripe is supported via StripeStoredPaymentService
                // Assuming method token existence implies Stripe method for now or checking gateway
                if ($defaultMethod->gateway !== 'stripe') {
                    continue;
                }

                $secret = config('services.stripe.secret');

                $result = $this->stripeService->chargeInvoice($invoice, $defaultMethod, $secret);

                if ($result->successful) {
                    $invoice->transactions()->create([
                        'gateway' => 'stripe',
                        'transaction_id' => $result->transactionId,
                        'amount' => $result->amount,
                        'currency' => $result->currency,
                        'status' => 'success',
                    ]);

                    $invoice->update([
                        'status' => 'paid',
                        'paid_at' => now(),
                    ]);

                    Log::info("Dunning: Successfully charged Invoice #{$invoice->id} using Stored Payment.");

                    // Fire paid sync in OrderService
                    app(OrderService::class)->syncInvoicePaid($invoice);
                } else {
                    Log::warning("Dunning: Failed to charge Invoice #{$invoice->id}: " . $result->failureMessage);
                }
            }
        }
    }
}
