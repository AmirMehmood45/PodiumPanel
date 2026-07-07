<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Setting;
use Srmklive\PayPal\Services\PayPal as PayPalClient;
use Throwable;

class PayPalRefundClient
{
    public function refundCapture(
        string $captureId,
        Invoice $invoice,
        float $amount,
        string $reason,
    ): GatewayRefundResult {
        try {
            $provider = new PayPalClient();
            $provider->setApiCredentials($this->config($invoice));
            $provider->getAccessToken();
            $response = $provider->refundCapturedPayment(
                $captureId,
                $invoice->invoice_number ?? ('INV-' . $invoice->id),
                $amount,
                $reason,
            );
        } catch (Throwable $e) {
            return GatewayRefundResult::failure($e->getMessage());
        }

        if (! is_array($response)) {
            return GatewayRefundResult::failure('PayPal refund response was not readable.');
        }

        $refundId = (string) ($response['id'] ?? '');
        $status = (string) ($response['status'] ?? '');
        $refundedAmount = (float) ($response['amount']['value'] ?? 0);
        $currency = strtoupper((string) ($response['amount']['currency_code'] ?? ''));

        if ($refundId === '') {
            return GatewayRefundResult::failure('PayPal refund did not include a refund ID.');
        }

        if ($status !== 'COMPLETED') {
            return GatewayRefundResult::failure('PayPal refund was not completed.');
        }

        if (abs($refundedAmount - $amount) >= 0.01) {
            return GatewayRefundResult::failure('PayPal refund amount did not match the requested amount.');
        }

        if ($currency !== strtoupper($invoice->currency)) {
            return GatewayRefundResult::failure('PayPal refund currency did not match the invoice.');
        }

        return GatewayRefundResult::success($refundId, $status, $refundedAmount, $currency, $response);
    }

    private function config(Invoice $invoice): array
    {
        $mode = Setting::where('key', 'paypal_mode')->value('value') ?: config('paypal.mode', 'sandbox');
        $clientId = Setting::where('key', 'paypal_client_id')->value('value') ?: config("paypal.$mode.client_id");
        $clientSecret = Setting::where('key', 'paypal_client_secret')->value('value') ?: config("paypal.$mode.client_secret");

        return [
            'mode' => $mode,
            $mode => [
                'client_id' => $clientId,
                'client_secret' => $clientSecret,
                'app_id' => config("paypal.$mode.app_id"),
            ],
            'payment_action' => config('paypal.payment_action', 'Sale'),
            'currency' => strtoupper($invoice->currency),
            'notify_url' => config('paypal.notify_url', ''),
            'locale' => config('paypal.locale', 'en_US'),
            'validate_ssl' => true,
            'timeout' => config('paypal.timeout', 30),
            'connect_timeout' => config('paypal.connect_timeout', 10),
            'max_retries' => config('paypal.max_retries', 2),
        ];
    }
}
