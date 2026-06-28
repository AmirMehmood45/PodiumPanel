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
    }

    public function test_easypaisa_callback_fails_closed_without_verified_response_hash(): void
    {
        $invoice = $this->createUnpaidInvoice(User::factory()->create(), 12.50, 'PKR');

        $this->post(route('client.invoices.callback', ['invoice' => $invoice, 'gateway' => 'easypaisa']), [
            'status' => '0000',
            'transactionId' => 'ep_unverified_123',
        ])
            ->assertRedirect(route('client.invoices.show', $invoice))
            ->assertSessionHas('error');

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
}
