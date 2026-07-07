<?php

namespace App\Services;

use App\Models\Invoice;
use Stripe\Refund;
use Stripe\Stripe;
use Throwable;

class StripeRefundClient
{
    public function refundPaymentIntent(
        string $paymentIntentId,
        Invoice $invoice,
        float $amount,
        ?string $secret,
        string $reason,
    ): GatewayRefundResult {
        if (blank($secret)) {
            return GatewayRefundResult::failure('Stripe secret is not configured.');
        }

        Stripe::setApiKey($secret);

        try {
            $refund = Refund::create([
                'payment_intent' => $paymentIntentId,
                'amount' => (int) round($amount * 100),
                'metadata' => [
                    'invoice_id' => (string) $invoice->id,
                    'reason' => $reason,
                ],
            ]);
        } catch (Throwable $e) {
            return GatewayRefundResult::failure($e->getMessage());
        }

        $refundId = (string) ($refund->id ?? '');
        $status = (string) ($refund->status ?? '');
        $refundedAmount = ((int) ($refund->amount ?? 0)) / 100;
        $currency = strtoupper((string) ($refund->currency ?? ''));

        if ($refundId === '') {
            return GatewayRefundResult::failure('Stripe refund did not include a refund ID.');
        }

        if ($status !== 'succeeded') {
            return GatewayRefundResult::failure('Stripe refund was not settled.');
        }

        if (abs($refundedAmount - $amount) >= 0.01) {
            return GatewayRefundResult::failure('Stripe refund amount did not match the requested amount.');
        }

        if ($currency !== strtoupper($invoice->currency)) {
            return GatewayRefundResult::failure('Stripe refund currency did not match the invoice.');
        }

        return GatewayRefundResult::success($refundId, $status, $refundedAmount, $currency, $refund->toArray());
    }
}
