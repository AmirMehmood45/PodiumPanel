<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\ClientService;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BillingService
{
    public function __construct(private readonly BillingCalculator $calculator)
    {
    }

    /**
     * Generate an invoice for a specific client service
     */
    public function generateInvoiceForService(ClientService $service): Invoice
    {
        $user = User::findOrFail($service->user_id);

        return $this->createInvoiceForItems($user, [[
            'description' => 'Renewal for ' . ($service->domain ?? 'Service #' . $service->id),
            'amount' => (float) $service->recurring_amount,
            'related_service_id' => $service->id,
            'product_id' => $service->product_id,
        ]], [
            'due_date' => $service->next_due_date,
        ]);
    }

    public function createInvoiceForItems(User $user, array $items, array $attributes = [], ?string $couponCode = null): Invoice
    {
        return DB::transaction(function () use ($user, $items, $attributes, $couponCode) {
            $calculation = $this->calculator->calculate($user, $items, $couponCode);

            $invoice = Invoice::create([
                'user_id' => $user->getOwnerId(),
                'status' => $attributes['status'] ?? 'unpaid',
                'subtotal' => $calculation['subtotal'],
                'tax' => $calculation['tax'],
                'total' => $calculation['total'],
                'currency' => $attributes['currency'] ?? (\App\Models\Setting::where('key', 'currency_code')->value('value') ?? 'USD'),
                'due_date' => $attributes['due_date'] ?? Carbon::now(),
            ]);

            foreach ($calculation['items'] as $item) {
                $invoice->items()->create([
                    'description' => $item['description'],
                    'amount' => $item['amount'],
                    'tax' => 0,
                    'related_service_id' => $item['related_service_id'] ?? null,
                    'is_prorated' => $item['is_prorated'] ?? false,
                ]);
            }

            if ($calculation['discount'] > 0) {
                $invoice->items()->create([
                    'description' => 'Discount (' . Str::upper($calculation['coupon']->code) . ')',
                    'amount' => -$calculation['discount'],
                    'tax' => 0,
                ]);

                $this->calculator->recordCouponUse($calculation['coupon']);
            }

            return $invoice;
        });
    }

    /**
     * Process a payment for an invoice
     */
    public function capturePayment(Invoice $invoice, string $gateway, string $transactionId): bool
    {
        return DB::transaction(function () use ($invoice, $gateway, $transactionId) {
            $invoice->transactions()->create([
                'gateway' => $gateway,
                'transaction_id' => $transactionId,
                'amount' => $invoice->total,
                'currency' => $invoice->currency,
                'status' => 'success',
            ]);

            $invoice->update([
                'status' => 'paid',
                'paid_at' => now(),
            ]);

            // Trigger event to provision/renew service here

            return true;
        });
    }
}
