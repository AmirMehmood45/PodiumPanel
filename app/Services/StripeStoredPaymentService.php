<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\PaymentMethod;
use Stripe\PaymentIntent;
use Stripe\Stripe;
use Throwable;

class StripeStoredPaymentService
{
    public function chargeInvoice(Invoice $invoice, PaymentMethod $paymentMethod, ?string $secret = null): StoredPaymentChargeResult
    {
        if (blank($secret)) {
            return StoredPaymentChargeResult::failure('Stripe secret is not configured.');
        }

        if (blank($paymentMethod->token)) {
            return StoredPaymentChargeResult::failure('Stored Stripe payment method is missing a token.');
        }

        Stripe::setApiKey($secret);

        try {
            $paymentIntent = PaymentIntent::create($this->paymentIntentPayload($invoice, $paymentMethod));
        } catch (Throwable $e) {
            return StoredPaymentChargeResult::failure($e->getMessage());
        }

        return $this->verifiedResult($paymentIntent, $invoice);
    }

    private function paymentIntentPayload(Invoice $invoice, PaymentMethod $paymentMethod): array
    {
        $payload = [
            'amount' => $this->invoiceAmountInMinorUnits($invoice),
            'currency' => strtolower($invoice->currency),
            'payment_method' => $paymentMethod->token,
            'confirm' => true,
            'off_session' => true,
            'description' => 'Invoice ' . ($invoice->invoice_number ?? '#' . $invoice->id),
            'metadata' => [
                'invoice_id' => (string) $invoice->id,
            ],
        ];

        $stripeCustomerId = $invoice->user?->stripe_id;

        if (filled($stripeCustomerId)) {
            $payload['customer'] = $stripeCustomerId;
        }

        return $payload;
    }

    private function verifiedResult(object $paymentIntent, Invoice $invoice): StoredPaymentChargeResult
    {
        $transactionId = (string) ($paymentIntent->id ?? '');
        $status = (string) ($paymentIntent->status ?? '');
        $amountReceived = (int) ($paymentIntent->amount_received ?? $paymentIntent->amount ?? 0);
        $currency = strtoupper((string) ($paymentIntent->currency ?? ''));

        if ($transactionId === '') {
            return StoredPaymentChargeResult::failure('Stripe payment intent did not include a transaction ID.');
        }

        if ($status !== 'succeeded') {
            return StoredPaymentChargeResult::failure('Stripe payment intent was not successful.');
        }

        if ($amountReceived !== $this->invoiceAmountInMinorUnits($invoice)) {
            return StoredPaymentChargeResult::failure('Stripe payment amount did not match the invoice.');
        }

        if ($currency !== strtoupper($invoice->currency)) {
            return StoredPaymentChargeResult::failure('Stripe payment currency did not match the invoice.');
        }

        return StoredPaymentChargeResult::success($transactionId, $amountReceived / 100, $currency);
    }

    private function invoiceAmountInMinorUnits(Invoice $invoice): int
    {
        return (int) round(((float) $invoice->total) * 100);
    }
}
