<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\User;
use App\Services\ProvisioningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class PaymentGatewayCallbackTest extends TestCase
{
    use RefreshDatabase;

    public function test_gateway_callback_route_is_registered(): void
    {
        $invoice = $this->createUnpaidInvoice(User::factory()->create(), 12.50, 'PKR');

        $this->assertSame(
            url("/payment/invoices/{$invoice->id}/jazzcash/callback"),
            route('client.invoices.callback', ['invoice' => $invoice->id, 'gateway' => 'jazzcash'])
        );

        $this->assertSame(
            url('/payment/webhooks/stripe'),
            route('payment.webhooks', ['gateway' => 'stripe'])
        );
    }

    public function test_easypaisa_callback_is_not_registered_as_supported_gateway(): void
    {
        $invoice = $this->createUnpaidInvoice(User::factory()->create(), 12.50, 'PKR');

        $this->post("/payment/invoices/{$invoice->id}/easypaisa/callback", [
            'status' => '0000',
            'transactionId' => 'ep_unverified_123',
        ])
            ->assertNotFound();

        $this->assertSame('unpaid', $invoice->fresh()->status);
        $this->assertNull($invoice->fresh()->paid_at);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_jazzcash_callback_rejects_failed_status_even_with_valid_hash(): void
    {
        config(['services.jazzcash.integrity_salt' => 'test_salt']);

        $invoice = $this->createUnpaidInvoice(User::factory()->create(), 12.50, 'PKR');
        $payload = $this->jazzcashPayload($invoice, responseCode: '124');

        $this->post(route('client.invoices.callback', ['invoice' => $invoice, 'gateway' => 'jazzcash']), $payload)
            ->assertRedirect(route('client.invoices.show', $invoice))
            ->assertSessionHas('error');

        $this->assertSame('unpaid', $invoice->fresh()->status);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_jazzcash_callback_rejects_invalid_hash(): void
    {
        config(['services.jazzcash.integrity_salt' => 'test_salt']);

        $invoice = $this->createUnpaidInvoice(User::factory()->create(), 12.50, 'PKR');
        $payload = $this->jazzcashPayload($invoice);
        $payload['pp_SecureHash'] = 'bad_hash';

        $this->post(route('client.invoices.callback', ['invoice' => $invoice, 'gateway' => 'jazzcash']), $payload)
            ->assertRedirect(route('client.invoices.show', $invoice))
            ->assertSessionHas('error');

        $this->assertSame('unpaid', $invoice->fresh()->status);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_jazzcash_callback_records_verified_payment_once(): void
    {
        config(['services.jazzcash.integrity_salt' => 'test_salt']);

        $invoice = $this->createUnpaidInvoice(User::factory()->create(), 12.50, 'PKR');
        $payload = $this->jazzcashPayload($invoice);

        $provisioning = Mockery::mock(ProvisioningService::class);
        $provisioning->shouldNotReceive('provisionAccount');
        $this->app->instance(ProvisioningService::class, $provisioning);

        $this->post(route('client.invoices.callback', ['invoice' => $invoice, 'gateway' => 'jazzcash']), $payload)
            ->assertRedirect(route('client.invoices.show', $invoice))
            ->assertSessionHas('success', 'JazzCash Payment successful!');

        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertNotNull($invoice->fresh()->paid_at);
        $this->assertDatabaseHas('transactions', [
            'invoice_id' => $invoice->id,
            'gateway' => 'jazzcash',
            'transaction_id' => $payload['pp_TxnRefNo'],
            'amount' => 12.50,
            'currency' => 'PKR',
            'status' => 'completed',
        ]);

        $this->post(route('client.invoices.callback', ['invoice' => $invoice, 'gateway' => 'jazzcash']), $payload)
            ->assertRedirect(route('client.invoices.show', $invoice))
            ->assertSessionHas('success', 'Payment already processed.');

        $this->assertDatabaseCount('transactions', 1);
    }

    public function test_stripe_webhook_requires_valid_signature_without_mutation(): void
    {
        config(['services.stripe.webhook_secret' => 'whsec_test_secret']);

        $invoice = $this->createUnpaidInvoice(User::factory()->create());
        $payload = $this->stripeCheckoutPayload($invoice, 'pi_bad_signature');

        $this->call(
            'POST',
            route('payment.webhooks', ['gateway' => 'stripe']),
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_STRIPE_SIGNATURE' => 't=' . time() . ',v1=invalid',
            ],
            $payload
        )->assertBadRequest();

        $this->assertSame('unpaid', $invoice->fresh()->status);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_stripe_webhook_records_verified_payment_and_replays_idempotently(): void
    {
        config(['services.stripe.webhook_secret' => 'whsec_test_secret']);

        $invoice = $this->createUnpaidInvoice(User::factory()->create());
        $payload = $this->stripeCheckoutPayload($invoice, 'pi_webhook_001');
        $signature = $this->stripeSignature($payload, 'whsec_test_secret');

        $provisioning = Mockery::mock(ProvisioningService::class);
        $provisioning->shouldNotReceive('provisionAccount');
        $this->app->instance(ProvisioningService::class, $provisioning);

        $this->call(
            'POST',
            route('payment.webhooks', ['gateway' => 'stripe']),
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_STRIPE_SIGNATURE' => $signature,
            ],
            $payload
        )
            ->assertOk()
            ->assertJsonPath('message', 'Payment recorded.');

        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertDatabaseHas('transactions', [
            'invoice_id' => $invoice->id,
            'gateway' => 'stripe',
            'transaction_id' => 'pi_webhook_001',
            'amount' => 25.00,
            'currency' => 'USD',
            'status' => 'completed',
        ]);

        $this->call(
            'POST',
            route('payment.webhooks', ['gateway' => 'stripe']),
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_STRIPE_SIGNATURE' => $signature,
            ],
            $payload
        )
            ->assertOk()
            ->assertJsonPath('message', 'Payment already processed.');

        $this->assertDatabaseCount('transactions', 1);
    }

    public function test_paypal_webhook_records_signed_capture_and_rejects_replay_conflicts(): void
    {
        config(['paypal.webhook_signing_secret' => 'paypal_test_secret']);

        $invoice = $this->createUnpaidInvoice(User::factory()->create());
        $payload = json_encode([
            'id' => 'WH-AUD048',
            'event_type' => 'PAYMENT.CAPTURE.COMPLETED',
            'resource' => [
                'id' => 'PAYPAL-CAPTURE-001',
                'custom_id' => (string) $invoice->id,
                'amount' => [
                    'value' => '25.00',
                    'currency_code' => 'USD',
                ],
            ],
        ]);

        $this->postSignedPayPalWebhook($payload, 'paypal_test_secret')
            ->assertOk()
            ->assertJsonPath('message', 'Payment recorded.');

        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertDatabaseHas('transactions', [
            'invoice_id' => $invoice->id,
            'gateway' => 'paypal',
            'transaction_id' => 'PAYPAL-CAPTURE-001',
            'amount' => 25.00,
            'currency' => 'USD',
            'status' => 'completed',
        ]);

        $otherInvoice = $this->createUnpaidInvoice(User::factory()->create());
        $conflictPayload = json_encode([
            'id' => 'WH-AUD048-CONFLICT',
            'event_type' => 'PAYMENT.CAPTURE.COMPLETED',
            'resource' => [
                'id' => 'PAYPAL-CAPTURE-001',
                'custom_id' => (string) $otherInvoice->id,
                'amount' => [
                    'value' => '25.00',
                    'currency_code' => 'USD',
                ],
            ],
        ]);

        $this->postSignedPayPalWebhook($conflictPayload, 'paypal_test_secret')
            ->assertStatus(409)
            ->assertJsonPath('message', 'Provider transaction ID is already linked to another payment.');

        $this->assertSame('unpaid', $otherInvoice->fresh()->status);
        $this->assertDatabaseCount('transactions', 1);
    }

    public function test_jazzcash_ipn_records_verified_payment_once(): void
    {
        config(['services.jazzcash.integrity_salt' => 'test_salt']);

        $invoice = $this->createUnpaidInvoice(User::factory()->create(), 12.50, 'PKR');
        $payload = $this->jazzcashPayload($invoice);

        $this->post(route('payment.webhooks', ['gateway' => 'jazzcash']), $payload)
            ->assertOk()
            ->assertJsonPath('message', 'Payment recorded.');

        $this->post(route('payment.webhooks', ['gateway' => 'jazzcash']), $payload)
            ->assertOk()
            ->assertJsonPath('message', 'Payment already processed.');

        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertDatabaseHas('transactions', [
            'invoice_id' => $invoice->id,
            'gateway' => 'jazzcash',
            'transaction_id' => $payload['pp_TxnRefNo'],
            'amount' => 12.50,
            'currency' => 'PKR',
            'status' => 'completed',
        ]);
        $this->assertDatabaseCount('transactions', 1);
    }

    public function test_client_payment_start_remains_non_mutating_when_gateway_is_not_configured(): void
    {
        config([
            'services.stripe.secret' => null,
            'paypal.sandbox.client_id' => null,
            'paypal.sandbox.client_secret' => null,
        ]);

        $client = User::factory()->create();
        $invoice = $this->createUnpaidInvoice($client);

        $this->actingAs($client)
            ->post(route('client.invoices.pay', $invoice), ['gateway' => 'stripe'])
            ->assertRedirect(route('client.invoices.show', $invoice))
            ->assertSessionHas('error');

        $this->assertSame('unpaid', $invoice->fresh()->status);
        $this->assertDatabaseCount('transactions', 0);
    }

    private function createUnpaidInvoice(User $user, float $amount = 25.00, string $currency = 'USD'): Invoice
    {
        return Invoice::create([
            'user_id' => $user->id,
            'status' => 'unpaid',
            'subtotal' => $amount,
            'tax' => 0,
            'total' => $amount,
            'currency' => $currency,
            'due_date' => now()->toDateString(),
        ]);
    }

    private function jazzcashPayload(Invoice $invoice, string $responseCode = '000'): array
    {
        $payload = [
            'pp_Version' => '1.1',
            'pp_TxnType' => 'MWALLET',
            'pp_Language' => 'EN',
            'pp_MerchantID' => 'MC123',
            'pp_SubMerchantID' => '',
            'pp_Password' => 'secret',
            'pp_TxnRefNo' => 'JC' . now()->format('YmdHis') . $invoice->id,
            'pp_Amount' => (string) ((int) round($invoice->total * 100)),
            'pp_TxnCurrency' => 'PKR',
            'pp_TxnDateTime' => now()->format('YmdHis'),
            'pp_BillReference' => 'INV' . $invoice->id,
            'pp_ResponseCode' => $responseCode,
            'pp_ResponseMessage' => $responseCode === '000' ? 'Success' : 'Failed',
        ];

        $payload['pp_SecureHash'] = $this->jazzcashSecureHash($payload, 'test_salt');

        return $payload;
    }

    private function jazzcashSecureHash(array $data, string $salt): string
    {
        unset($data['pp_SecureHash']);
        ksort($data);

        $values = array_filter($data, fn ($value) => $value !== null && $value !== '');
        $hashString = $salt . '&' . implode('&', $values);

        return hash_hmac('sha256', $hashString, $salt);
    }

    private function stripeCheckoutPayload(Invoice $invoice, string $paymentIntent): string
    {
        return json_encode([
            'id' => 'evt_' . $paymentIntent,
            'object' => 'event',
            'type' => 'checkout.session.completed',
            'data' => [
                'object' => [
                    'id' => 'cs_' . $paymentIntent,
                    'object' => 'checkout.session',
                    'client_reference_id' => (string) $invoice->id,
                    'payment_status' => 'paid',
                    'payment_intent' => $paymentIntent,
                    'amount_total' => (int) round($invoice->total * 100),
                    'currency' => strtolower($invoice->currency),
                    'metadata' => [
                        'invoice_id' => (string) $invoice->id,
                    ],
                ],
            ],
        ], JSON_THROW_ON_ERROR);
    }

    private function stripeSignature(string $payload, string $secret): string
    {
        $timestamp = time();
        $signature = hash_hmac('sha256', $timestamp . '.' . $payload, $secret);

        return "t={$timestamp},v1={$signature}";
    }

    private function postSignedPayPalWebhook(string $payload, string $secret)
    {
        $transmissionId = 'txn-' . md5($payload);
        $timestamp = now()->toIso8601String();
        $signature = base64_encode(hash_hmac('sha256', $transmissionId . '|' . $timestamp . '|' . $payload, $secret, true));

        return $this->call(
            'POST',
            route('payment.webhooks', ['gateway' => 'paypal']),
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_PAYPAL_TRANSMISSION_ID' => $transmissionId,
                'HTTP_PAYPAL_TRANSMISSION_TIME' => $timestamp,
                'HTTP_PAYPAL_TRANSMISSION_SIG' => $signature,
            ],
            $payload
        );
    }
}
