<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Setting;
use App\Models\Transaction;
use App\Services\InvoicePaymentCompletionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Srmklive\PayPal\Services\PayPal as PayPalClient;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;
use UnexpectedValueException;

class PaymentWebhookController extends Controller
{
    public function __construct(private readonly InvoicePaymentCompletionService $payments)
    {
    }

    public function __invoke(Request $request, string $gateway): JsonResponse
    {
        return match ($gateway) {
            'stripe' => $this->stripe($request),
            'paypal' => $this->paypal($request),
            'jazzcash' => $this->jazzcash($request),
            default => response()->json(['message' => 'Unsupported gateway.'], 404),
        };
    }

    private function stripe(Request $request): JsonResponse
    {
        $secret = $this->setting('stripe_webhook_secret') ?: config('services.stripe.webhook_secret');

        if (blank($secret) || blank($request->header('Stripe-Signature'))) {
            return response()->json(['message' => 'Stripe webhook signature is required.'], 400);
        }

        try {
            $event = Webhook::constructEvent($request->getContent(), $request->header('Stripe-Signature'), $secret);
        } catch (UnexpectedValueException|SignatureVerificationException) {
            return response()->json(['message' => 'Invalid Stripe webhook signature.'], 400);
        }

        if ($event->type !== 'checkout.session.completed') {
            return response()->json(['message' => 'Webhook event ignored.']);
        }

        $session = $event->data->object;
        $invoiceId = (string) ($session->client_reference_id ?? data_get($session, 'metadata.invoice_id', ''));
        $transactionId = (string) ($session->payment_intent ?? '');

        if (($session->payment_status ?? null) !== 'paid' || blank($invoiceId) || blank($transactionId)) {
            return response()->json(['message' => 'Stripe webhook payload is incomplete.'], 422);
        }

        return $this->recordProviderPayment(
            gateway: 'stripe',
            invoiceId: $invoiceId,
            transactionId: $transactionId,
            amount: ((int) ($session->amount_total ?? 0)) / 100,
            currency: strtoupper((string) ($session->currency ?? '')),
        );
    }

    private function paypal(Request $request): JsonResponse
    {
        $secret = config('paypal.webhook_signing_secret');
        $webhookId = config('paypal.webhook_id');

        if (blank($secret) && blank($webhookId)) {
            return response()->json(['message' => 'PayPal webhook verification is not configured.'], 400);
        }

        if (!$this->hasValidPayPalSignature($request, (string) $secret)) {
            return response()->json(['message' => 'Invalid PayPal webhook signature.'], 400);
        }

        $event = $request->json()->all();

        if (($event['event_type'] ?? null) !== 'PAYMENT.CAPTURE.COMPLETED') {
            return response()->json(['message' => 'Webhook event ignored.']);
        }

        $resource = $event['resource'] ?? [];
        $invoiceId = (string) ($resource['custom_id'] ?? $resource['invoice_id'] ?? data_get($resource, 'supplementary_data.related_ids.invoice_id', ''));
        $transactionId = (string) ($resource['id'] ?? '');
        $amount = (float) data_get($resource, 'amount.value', 0);
        $currency = strtoupper((string) data_get($resource, 'amount.currency_code', ''));

        if (blank($invoiceId) || blank($transactionId)) {
            return response()->json(['message' => 'PayPal webhook payload is incomplete.'], 422);
        }

        return $this->recordProviderPayment('paypal', $invoiceId, $transactionId, $amount, $currency);
    }

    private function jazzcash(Request $request): JsonResponse
    {
        $salt = config('services.jazzcash.integrity_salt');

        if (blank($salt) || blank($request->input('pp_SecureHash'))) {
            return response()->json(['message' => 'JazzCash secure hash is required.'], 400);
        }

        $expectedHash = $this->jazzcashSecureHash($request->except(['_token']), $salt);

        if (!hash_equals(strtolower($expectedHash), strtolower((string) $request->input('pp_SecureHash')))) {
            return response()->json(['message' => 'Invalid JazzCash secure hash.'], 400);
        }

        if ($request->input('pp_ResponseCode') !== '000') {
            return response()->json(['message' => 'JazzCash payment was not successful.'], 422);
        }

        $invoiceId = str_replace('INV', '', (string) $request->input('pp_BillReference'));
        $transactionId = (string) $request->input('pp_TxnRefNo');

        if (blank($invoiceId) || blank($transactionId)) {
            return response()->json(['message' => 'JazzCash IPN payload is incomplete.'], 422);
        }

        return $this->recordProviderPayment(
            gateway: 'jazzcash',
            invoiceId: $invoiceId,
            transactionId: $transactionId,
            amount: ((int) $request->input('pp_Amount')) / 100,
            currency: strtoupper((string) $request->input('pp_TxnCurrency')),
        );
    }

    private function recordProviderPayment(
        string $gateway,
        string $invoiceId,
        string $transactionId,
        float $amount,
        string $currency,
    ): JsonResponse {
        $transaction = Transaction::where('transaction_id', $transactionId)->first();

        if ($transaction) {
            return $transaction->gateway === $gateway && (string) $transaction->invoice_id === (string) $invoiceId
                ? response()->json(['message' => 'Payment already processed.'])
                : response()->json(['message' => 'Provider transaction ID is already linked to another payment.'], 409);
        }

        $invoice = Invoice::find($invoiceId);

        if (!$invoice) {
            return response()->json(['message' => 'Invoice not found.'], 404);
        }

        if ($invoice->status === 'paid') {
            return response()->json(['message' => 'Invoice is already paid.'], 409);
        }

        if (abs($amount - $invoice->balanceDue()) >= 0.01 || strtoupper($invoice->currency) !== strtoupper($currency)) {
            return response()->json(['message' => 'Webhook payment amount or currency does not match invoice balance.'], 422);
        }

        $completed = $this->payments->recordVerifiedPayment($invoice, $gateway, $transactionId, $amount, $currency);

        if (!$completed) {
            return response()->json(['message' => 'Webhook payment could not be recorded.'], 422);
        }

        return response()->json(['message' => 'Payment recorded.']);
    }

    private function hasValidPayPalSignature(Request $request, string $secret): bool
    {
        $webhookId = config('paypal.webhook_id');

        if (filled($webhookId)) {
            try {
                $provider = new PayPalClient(config('paypal'));

                return $provider->verifyWebHookLocally([
                    'PAYPAL-AUTH-ALGO' => (string) $request->header('PayPal-Auth-Algo', 'SHA256withRSA'),
                    'PAYPAL-TRANSMISSION-ID' => (string) $request->header('PayPal-Transmission-Id', ''),
                    'PAYPAL-CERT-URL' => (string) $request->header('PayPal-Cert-Url', ''),
                    'PAYPAL-TRANSMISSION-SIG' => (string) $request->header('PayPal-Transmission-Sig', ''),
                    'PAYPAL-TRANSMISSION-TIME' => (string) $request->header('PayPal-Transmission-Time', ''),
                ], $webhookId, $request->getContent());
            } catch (\Throwable) {
                return false;
            }
        }

        $transmissionId = (string) $request->header('PayPal-Transmission-Id', '');
        $timestamp = (string) $request->header('PayPal-Transmission-Time', '');
        $signature = (string) $request->header('PayPal-Transmission-Sig', '');

        if (blank($transmissionId) || blank($timestamp) || blank($signature)) {
            return false;
        }

        $expected = base64_encode(hash_hmac('sha256', $transmissionId . '|' . $timestamp . '|' . $request->getContent(), $secret, true));

        return hash_equals($expected, $signature);
    }

    private function jazzcashSecureHash(array $data, string $salt): string
    {
        unset($data['pp_SecureHash']);
        ksort($data);

        $values = array_filter($data, fn ($value) => $value !== null && $value !== '');
        $hashString = $salt . '&' . implode('&', $values);

        return hash_hmac('sha256', $hashString, $salt);
    }

    private function setting(string $key): ?string
    {
        return Setting::where('key', $key)->value('value');
    }
}
