<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\Invoice;
use App\Services\InvoicePaymentCompletionService;
use Illuminate\Http\Request;
use Stripe\Stripe;
use Stripe\Checkout\Session as StripeSession;
use Srmklive\PayPal\Services\PayPal as PayPalClient;

class PaymentController extends Controller
{
    public function __construct(private readonly InvoicePaymentCompletionService $payments)
    {
    }

    public function pay(Request $request, Invoice $invoice, ?string $gateway = null)
    {
        if ($invoice->user_id !== $request->user()->getOwnerId()) {
            abort(403);
        }

        $gateway ??= $request->input('gateway');

        validator(['gateway' => $gateway], [
            'gateway' => 'required|in:stripe,paypal,easypaisa,jazzcash',
        ])->validate();

        if ($request->filled('payment_method_id')) {
            validator($request->only('payment_method_id'), [
                'payment_method_id' => ['integer', 'exists:payment_methods,id'],
            ])->validate();

            $paymentMethod = \App\Models\PaymentMethod::where('user_id', $request->user()->getOwnerId())
                ->where('gateway', $gateway)
                ->findOrFail($request->integer('payment_method_id'));

            if (blank($paymentMethod->token)) {
                return redirect()->route('client.invoices.show', $invoice)->with('error', 'Saved payment method is unavailable.');
            }
        }

        if ($invoice->status === 'paid') {
            return redirect()->route('client.invoices.show', $invoice)->with('error', 'This invoice is already paid.');
        }

        if ($gateway === 'stripe') {
            return $this->payWithStripe($invoice);
        } elseif ($gateway === 'paypal') {
            return $this->payWithPayPal($invoice);
        } elseif ($gateway === 'easypaisa') {
            return $this->payWithEasypaisa($invoice);
        } elseif ($gateway === 'jazzcash') {
            return $this->payWithJazzcash($invoice);
        }

        return back()->with('error', 'Invalid payment gateway.');
    }

    protected function payWithStripe(Invoice $invoice)
    {
        $stripeSecret = $this->setting('stripe_secret') ?: config('services.stripe.secret');

        if (blank($stripeSecret)) {
            return $this->gatewayUnavailable($invoice);
        }

        Stripe::setApiKey($stripeSecret);

        try {
            $checkout_session = StripeSession::create([
                'payment_method_types' => ['card'],
                'client_reference_id' => (string) $invoice->id,
                'metadata' => [
                    'invoice_id' => (string) $invoice->id,
                ],
                'line_items' => [[
                    'price_data' => [
                        'currency' => strtolower($invoice->currency),
                        'product_data' => [
                            'name' => 'Invoice #' . $invoice->id,
                        ],
                        'unit_amount' => (int)($invoice->total * 100), // Stripe expects cents
                    ],
                    'quantity' => 1,
                ]],
                'mode' => 'payment',
                'success_url' => route('client.invoices.callback', ['invoice' => $invoice->id, 'gateway' => 'stripe']) . '?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => route('client.invoices.show', $invoice->id),
            ]);
        } catch (\Throwable) {
            return $this->gatewayUnavailable($invoice);
        }

        return redirect()->away($checkout_session->url);
    }

    protected function getPaypalConfig()
    {
        $mode = $this->setting('paypal_mode') ?: config('paypal.mode', 'sandbox');
        $clientId = $this->setting('paypal_client_id') ?: config("paypal.$mode.client_id");
        $clientSecret = $this->setting('paypal_client_secret') ?: config("paypal.$mode.client_secret");

        return [
            'mode'    => $mode,
            $mode => [
                'client_id'         => $clientId,
                'client_secret'     => $clientSecret,
                'app_id'            => 'APP-80W284485P519543T',
            ],
            'payment_action' => 'Sale',
            'currency'       => \App\Models\Setting::where('key', 'currency_code')->value('value') ?? 'USD',
            'notify_url'     => '',
            'locale'         => 'en_US',
            'validate_ssl'   => true,
        ];
    }

    protected function payWithPayPal(Invoice $invoice)
    {
        $config = $this->getPaypalConfig();

        if (blank($config[$config['mode']]['client_id'] ?? null) || blank($config[$config['mode']]['client_secret'] ?? null)) {
            return $this->gatewayUnavailable($invoice);
        }

        try {
            $provider = new PayPalClient;
            $provider->setApiCredentials($config);
            $provider->getAccessToken();

            $response = $provider->createOrder([
                "intent" => "CAPTURE",
                "application_context" => [
                    "return_url" => route('client.invoices.callback', ['invoice' => $invoice->id, 'gateway' => 'paypal']),
                    "cancel_url" => route('client.invoices.show', $invoice->id),
                ],
                "purchase_units" => [
                    0 => [
                        "custom_id" => (string) $invoice->id,
                        "amount" => [
                            "currency_code" => strtoupper($invoice->currency),
                            "value" => number_format($invoice->total, 2, '.', '')
                        ]
                    ]
                ]
            ]);
        } catch (\Throwable) {
            return $this->gatewayUnavailable($invoice);
        }

        if (isset($response['id']) && $response['id'] != null) {
            foreach ($response['links'] as $links) {
                if ($links['rel'] == 'approve') {
                    return redirect()->away($links['href']);
                }
            }
        }

        return redirect()->route('client.invoices.show', $invoice)->with('error', 'Something went wrong with PayPal.');
    }

    protected function payWithEasypaisa(Invoice $invoice)
    {
        return $this->gatewayUnavailable($invoice);
    }

    protected function payWithJazzcash(Invoice $invoice)
    {
        $merchantId = config('services.jazzcash.merchant_id');
        $password = config('services.jazzcash.password');
        $salt = config('services.jazzcash.integrity_salt');

        if (blank($merchantId) || blank($password) || blank($salt)) {
            return $this->gatewayUnavailable($invoice);
        }

        $url = config('services.jazzcash.sandbox')
            ? 'https://sandbox.jazzcash.com.pk/CustomerPortal/transactionmanagement/merchantform/'
            : 'https://payments.jazzcash.com.pk/CustomerPortal/transactionmanagement/merchantform/';

        $DateTime = date('YmdHis');
        $TxnRefNo = 'JC' . $DateTime . $invoice->id;
        $Amount = (int) ($invoice->total * 100);

        $post_data = [
            'pp_Version' => '1.1',
            'pp_TxnType' => 'MWALLET',
            'pp_Language' => 'EN',
            'pp_MerchantID' => $merchantId,
            'pp_SubMerchantID' => '',
            'pp_Password' => $password,
            'pp_BankID' => 'TBANK',
            'pp_ProductID' => 'RETL',
            'pp_TxnRefNo' => $TxnRefNo,
            'pp_Amount' => $Amount,
            'pp_TxnCurrency' => 'PKR',
            'pp_TxnDateTime' => $DateTime,
            'pp_BillReference' => 'INV' . $invoice->id,
            'pp_Description' => 'Invoice #' . $invoice->id,
            'pp_TxnExpiryDateTime' => date('YmdHis', strtotime('+1 Days')),
            'pp_ReturnURL' => route('client.invoices.callback', ['invoice' => $invoice->id, 'gateway' => 'jazzcash']),
            'pp_SecureHash' => ''
        ];

        $post_data['pp_SecureHash'] = $this->jazzcashSecureHash($post_data, $salt);

        return view('client.payment.redirect', [
            'url' => $url,
            'inputs' => $post_data,
            'gateway' => 'JazzCash'
        ]);
    }

    public function callback(Request $request, Invoice $invoice, $gateway)
    {
        if ($invoice->status === 'paid') {
            return redirect()->route('client.invoices.show', $invoice)->with('success', 'Payment already processed.');
        }

        if ($gateway === 'stripe') {
            $stripeSecret = $this->setting('stripe_secret') ?: config('services.stripe.secret');

            if (blank($stripeSecret) || blank($request->get('session_id'))) {
                return $this->paymentFailed($invoice);
            }

            try {
                Stripe::setApiKey($stripeSecret);
                $session = StripeSession::retrieve($request->get('session_id'));
            } catch (\Throwable) {
                return $this->paymentFailed($invoice);
            }

            if ($this->isValidStripeSession($session, $invoice)) {
                $completed = $this->payments->recordVerifiedPayment(
                    $invoice,
                    'stripe',
                    (string) $session->payment_intent,
                    ((int) $session->amount_total) / 100,
                    strtoupper((string) $session->currency),
                );

                if (!$completed) {
                    return $this->paymentFailed($invoice);
                }

                return redirect()->route('client.invoices.show', $invoice)->with('success', 'Payment successful!');
            }
        } elseif ($gateway === 'paypal') {
            $config = $this->getPaypalConfig();

            if (blank($config[$config['mode']]['client_id'] ?? null) || blank($config[$config['mode']]['client_secret'] ?? null) || blank($request->token)) {
                return $this->paymentFailed($invoice);
            }

            try {
                $provider = new PayPalClient;
                $provider->setApiCredentials($config);
                $provider->getAccessToken();
                $response = $provider->capturePaymentOrder($request->token);
            } catch (\Throwable) {
                return $this->paymentFailed($invoice);
            }

            if ($this->isValidPayPalCapture($response, $invoice)) {
                $capture = $response['purchase_units'][0]['payments']['captures'][0] ?? null;
                $transactionId = $capture['id'] ?? $response['id'];

                $completed = $this->payments->recordVerifiedPayment(
                    $invoice,
                    'paypal',
                    $transactionId,
                    (float) ($capture['amount']['value'] ?? $invoice->total),
                    strtoupper($capture['amount']['currency_code'] ?? $invoice->currency),
                );

                if (!$completed) {
                    return $this->paymentFailed($invoice);
                }

                return redirect()->route('client.invoices.show', $invoice)->with('success', 'Payment successful!');
            }
        } elseif ($gateway === 'easypaisa') {
            return $this->paymentFailed($invoice);
        } elseif ($gateway === 'jazzcash') {
            if (!$this->isValidJazzcashCallback($request, $invoice)) {
                return $this->paymentFailed($invoice);
            }

            $completed = $this->payments->recordVerifiedPayment(
                $invoice,
                'jazzcash',
                (string) $request->input('pp_TxnRefNo'),
                ((int) $request->input('pp_Amount')) / 100,
                strtoupper((string) $request->input('pp_TxnCurrency')),
            );

            if (!$completed) {
                return $this->paymentFailed($invoice);
            }

            return redirect()->route('client.invoices.show', $invoice)->with('success', 'JazzCash Payment successful!');
        }

        return $this->paymentFailed($invoice);
    }

    private function isValidStripeSession(object $session, Invoice $invoice): bool
    {
        $invoiceId = (string) ($session->client_reference_id ?? $session->metadata->invoice_id ?? '');
        $amount = (int) ($session->amount_total ?? 0);
        $currency = strtoupper((string) ($session->currency ?? ''));

        return ($session->payment_status ?? null) === 'paid'
            && $invoiceId === (string) $invoice->id
            && $amount === (int) round($invoice->total * 100)
            && $currency === strtoupper($invoice->currency)
            && filled($session->payment_intent ?? null);
    }

    private function isValidPayPalCapture(array $response, Invoice $invoice): bool
    {
        $capture = $response['purchase_units'][0]['payments']['captures'][0] ?? null;

        if (($response['status'] ?? null) !== 'COMPLETED' || !$capture) {
            return false;
        }

        $amount = (float) ($capture['amount']['value'] ?? 0);
        $currency = strtoupper((string) ($capture['amount']['currency_code'] ?? ''));
        $customId = (string) ($response['purchase_units'][0]['custom_id'] ?? '');

        return $customId === (string) $invoice->id
            && abs($amount - (float) $invoice->total) < 0.01
            && $currency === strtoupper($invoice->currency)
            && filled($capture['id'] ?? null);
    }

    private function isValidJazzcashCallback(Request $request, Invoice $invoice): bool
    {
        $salt = config('services.jazzcash.integrity_salt');

        if (blank($salt) || blank($request->input('pp_SecureHash'))) {
            return false;
        }

        $expectedHash = $this->jazzcashSecureHash($request->except(['_token']), $salt);

        if (!hash_equals(strtolower($expectedHash), strtolower((string) $request->input('pp_SecureHash')))) {
            return false;
        }

        return $request->input('pp_ResponseCode') === '000'
            && $request->input('pp_BillReference') === 'INV' . $invoice->id
            && (int) $request->input('pp_Amount') === (int) round($invoice->total * 100)
            && strtoupper((string) $request->input('pp_TxnCurrency')) === 'PKR'
            && filled($request->input('pp_TxnRefNo'));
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

    private function gatewayUnavailable(Invoice $invoice)
    {
        return redirect()
            ->route('client.invoices.show', $invoice)
            ->with('error', 'Online payments are unavailable until gateway verification is configured. Please use the payment instructions on this invoice or contact support.');
    }

    private function paymentFailed(Invoice $invoice)
    {
        return redirect()->route('client.invoices.show', $invoice)->with('error', 'Payment failed or was cancelled.');
    }
}
