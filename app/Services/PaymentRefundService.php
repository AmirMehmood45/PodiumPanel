<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Setting;
use App\Models\Transaction;
use Illuminate\Support\Str;

class PaymentRefundService
{
    private const PROVIDER_GATEWAYS = ['stripe', 'paypal'];
    private const SETTLED_STATUSES = ['completed', 'success'];

    public function __construct(
        private readonly StripeRefundClient $stripe,
        private readonly PayPalRefundClient $paypal,
    ) {
    }

    public function refundInvoice(Invoice $invoice, float $amount, string $reason): PaymentRefundResult
    {
        $amount = $this->money($amount);

        if ($amount <= 0.0) {
            return PaymentRefundResult::failure('Refund amount must be greater than zero.');
        }

        $remaining = $amount;
        $refundTransactions = [];

        foreach ($this->providerPayments($invoice) as $payment) {
            if ($remaining <= 0.0) {
                break;
            }

            $refundable = min($remaining, $this->refundableAmount($payment));

            if ($refundable <= 0.0) {
                continue;
            }

            $refund = $this->refundProviderPayment($payment, $invoice, $refundable, $reason);

            if (! $refund->successful || blank($refund->refundId)) {
                return PaymentRefundResult::failure($refund->failureMessage ?? 'Provider refund failed.');
            }

            $refundTransactions[] = [
                'gateway' => $payment->gateway,
                'transaction_id' => $refund->refundId,
                'refunded_transaction_id' => $payment->id,
                'amount' => -1 * $this->money($refundable),
                'currency' => $refund->currency ?? $invoice->currency,
                'status' => 'success',
                'provider_status' => $refund->status,
                'metadata' => [
                    'provider_payload' => $refund->payload,
                    'original_transaction_id' => $payment->transaction_id,
                ],
            ];

            $remaining = $this->money($remaining - $refundable);
        }

        if ($remaining > 0.0) {
            $refundTransactions[] = [
                'gateway' => 'manual_refund',
                'transaction_id' => 'refund_' . $invoice->id . '_' . Str::lower(Str::random(12)),
                'refunded_transaction_id' => null,
                'amount' => -1 * $remaining,
                'currency' => $invoice->currency,
                'status' => 'success',
                'provider_status' => 'manual',
                'metadata' => [
                    'reason' => $reason,
                ],
            ];
        }

        return PaymentRefundResult::success($refundTransactions);
    }

    private function providerPayments(Invoice $invoice)
    {
        return $invoice->transactions()
            ->whereIn('gateway', self::PROVIDER_GATEWAYS)
            ->whereIn('status', self::SETTLED_STATUSES)
            ->where('amount', '>', 0)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();
    }

    private function refundableAmount(Transaction $transaction): float
    {
        $alreadyRefunded = (float) Transaction::where('refunded_transaction_id', $transaction->id)
            ->whereIn('status', self::SETTLED_STATUSES)
            ->sum('amount');

        return $this->money(max(0, (float) $transaction->amount + $alreadyRefunded));
    }

    private function refundProviderPayment(
        Transaction $payment,
        Invoice $invoice,
        float $amount,
        string $reason,
    ): GatewayRefundResult {
        if ($payment->gateway === 'stripe') {
            $secret = Setting::where('key', 'stripe_secret')->value('value') ?: config('services.stripe.secret');

            return $this->stripe->refundPaymentIntent($payment->transaction_id, $invoice, $amount, $secret, $reason);
        }

        if ($payment->gateway === 'paypal') {
            return $this->paypal->refundCapture($payment->transaction_id, $invoice, $amount, $reason);
        }

        return GatewayRefundResult::failure('Unsupported provider refund gateway.');
    }

    private function money(float $amount): float
    {
        return round($amount, 2);
    }
}
