<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\InvoiceAdjustment;
use App\Models\User;
use App\Services\GatewayRefundResult;
use App\Services\StripeRefundClient;
use Database\Seeders\InitialDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use LogicException;
use Mockery;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class InvoiceAdjustmentAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_record_immutable_invoice_adjustment_with_audit_trail(): void
    {
        $admin = $this->createAdmin();
        $client = User::factory()->create();
        $invoice = Invoice::create([
            'user_id' => $client->id,
            'status' => 'unpaid',
            'subtotal' => 90,
            'tax' => 10,
            'total' => 100,
            'currency' => 'USD',
            'due_date' => now()->addWeek()->toDateString(),
        ]);

        $this->actingAs($admin)
            ->from(route('admin.invoices.show', $invoice))
            ->post(route('admin.invoices.adjustments.store', $invoice), [
                'amount' => '-10.00',
                'tax' => '-1.50',
                'reason' => 'Correct duplicate setup charge',
            ])
            ->assertRedirect(route('admin.invoices.show', $invoice))
            ->assertSessionHas('status', 'Invoice adjustment recorded successfully.');

        $invoice->refresh();
        $adjustment = InvoiceAdjustment::sole();

        $this->assertEquals('88.50', $invoice->total);
        $this->assertSame(InvoiceAdjustment::TYPE_ADJUSTMENT, $adjustment->type);
        $this->assertEquals('-11.50', $adjustment->total_delta);
        $this->assertEquals('88.50', $adjustment->balance_after);
        $this->assertSame($admin->id, $adjustment->admin_id);

        $this->assertDatabaseHas('audits', [
            'auditable_type' => InvoiceAdjustment::class,
            'auditable_id' => $adjustment->id,
            'event' => 'created',
        ]);

        $this->expectException(LogicException::class);
        $adjustment->update(['reason' => 'Changed after posting']);
    }

    public function test_admin_can_void_unpaid_invoice_without_deleting_invoice_items(): void
    {
        $admin = $this->createAdmin();
        $client = User::factory()->create();
        $invoice = $this->createInvoice($client, 75, 'unpaid');
        $invoice->items()->create([
            'description' => 'Hosting plan',
            'amount' => 75,
            'tax' => 0,
        ]);

        $this->actingAs($admin)
            ->from(route('admin.invoices.show', $invoice))
            ->post(route('admin.invoices.void', $invoice), [
                'reason' => 'Invoice issued to wrong client',
            ])
            ->assertRedirect(route('admin.invoices.show', $invoice))
            ->assertSessionHas('status', 'Invoice voided with an immutable adjustment record.');

        $invoice->refresh();
        $adjustment = InvoiceAdjustment::sole();

        $this->assertSame('cancelled', $invoice->status);
        $this->assertEquals('0.00', $invoice->total);
        $this->assertSame(1, $invoice->items()->count());
        $this->assertSame(InvoiceAdjustment::TYPE_VOID, $adjustment->type);
        $this->assertEquals('-75.00', $adjustment->total_delta);
    }

    public function test_paid_invoice_uses_credit_note_policy_instead_of_direct_adjustment(): void
    {
        $admin = $this->createAdmin();
        $client = User::factory()->create();
        $invoice = $this->createInvoice($client, 60, 'paid');

        $this->actingAs($admin)
            ->from(route('admin.invoices.show', $invoice))
            ->post(route('admin.invoices.adjustments.store', $invoice), [
                'amount' => '-5.00',
                'reason' => 'Late discount',
            ])
            ->assertRedirect(route('admin.invoices.show', $invoice))
            ->assertSessionHasErrors('adjustment');

        $this->actingAs($admin)
            ->from(route('admin.invoices.show', $invoice))
            ->post(route('admin.invoices.credit-notes.store', $invoice), [
                'amount' => '15.00',
                'reason' => 'Service credit',
            ])
            ->assertRedirect(route('admin.invoices.show', $invoice))
            ->assertSessionHas('status', 'Credit note recorded successfully.');

        $invoice->refresh();
        $adjustment = InvoiceAdjustment::sole();

        $this->assertSame('paid', $invoice->status);
        $this->assertEquals('45.00', $invoice->total);
        $this->assertSame(InvoiceAdjustment::TYPE_CREDIT_NOTE, $adjustment->type);
        $this->assertDatabaseHas('transactions', [
            'invoice_id' => $invoice->id,
            'gateway' => 'manual_refund',
            'amount' => '-15.00',
            'status' => 'success',
        ]);
    }

    public function test_api_refund_creates_credit_note_adjustment(): void
    {
        $this->seed(InitialDataSeeder::class);
        $admin = User::where('email', 'admin@admin.com')->firstOrFail();
        $client = User::factory()->create();
        $invoice = $this->createInvoice($client, 42.25, 'paid');

        Sanctum::actingAs($admin);

        $this->postJson("/api/admin/invoices/{$invoice->id}/refund", [
            'reason' => 'Duplicate payment',
        ])
            ->assertOk()
            ->assertJsonPath('message', 'Invoice refunded successfully.')
            ->assertJsonPath('invoice.status', 'refunded');

        $invoice->refresh();
        $adjustment = InvoiceAdjustment::sole();

        $this->assertSame('refunded', $invoice->status);
        $this->assertEquals('0.00', $invoice->total);
        $this->assertSame(InvoiceAdjustment::TYPE_CREDIT_NOTE, $adjustment->type);
        $this->assertEquals('-42.25', $adjustment->total_delta);
    }

    public function test_api_refund_settles_supported_gateway_before_recording_credit_note(): void
    {
        config(['services.stripe.secret' => 'sk_test_refunds']);

        $this->seed(InitialDataSeeder::class);
        $admin = User::where('email', 'admin@admin.com')->firstOrFail();
        $client = User::factory()->create();
        $invoice = $this->createInvoice($client, 100, 'paid');
        $payment = $invoice->transactions()->create([
            'user_id' => $client->id,
            'gateway' => 'stripe',
            'transaction_id' => 'pi_paid_refundable',
            'amount' => 100,
            'currency' => 'USD',
            'status' => 'completed',
        ]);

        $stripe = Mockery::mock(StripeRefundClient::class);
        $stripe->shouldReceive('refundPaymentIntent')
            ->once()
            ->with('pi_paid_refundable', Mockery::type(Invoice::class), 40.00, 'sk_test_refunds', 'Customer requested refund')
            ->andReturn(GatewayRefundResult::success('re_provider_123', 'succeeded', 40.00, 'USD', [
                'id' => 're_provider_123',
                'status' => 'succeeded',
            ]));
        $this->app->instance(StripeRefundClient::class, $stripe);

        Sanctum::actingAs($admin);

        $this->postJson("/api/admin/invoices/{$invoice->id}/refund", [
            'amount' => '40.00',
            'reason' => 'Customer requested refund',
        ])
            ->assertOk()
            ->assertJsonPath('message', 'Invoice refunded successfully.')
            ->assertJsonPath('invoice.status', 'paid');

        $invoice->refresh();

        $this->assertSame('paid', $invoice->status);
        $this->assertEquals('60.00', $invoice->total);
        $this->assertSame(60.00, $invoice->paidAmount());
        $this->assertSame(0.00, $invoice->balanceDue());
        $this->assertDatabaseHas('transactions', [
            'invoice_id' => $invoice->id,
            'gateway' => 'stripe',
            'transaction_id' => 're_provider_123',
            'refunded_transaction_id' => $payment->id,
            'amount' => '-40.00',
            'status' => 'success',
            'provider_status' => 'succeeded',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.reports.index'))
            ->assertOk()
            ->assertSee('Gateway Settlement')
            ->assertSee('Provider Refunds')
            ->assertSee('re_provider_123')
            ->assertSee('pi_paid_refundable');
    }

    public function test_provider_refund_failure_does_not_mutate_local_invoice(): void
    {
        config(['services.stripe.secret' => 'sk_test_refunds']);

        $this->seed(InitialDataSeeder::class);
        $admin = User::where('email', 'admin@admin.com')->firstOrFail();
        $client = User::factory()->create();
        $invoice = $this->createInvoice($client, 80, 'paid');
        $invoice->transactions()->create([
            'user_id' => $client->id,
            'gateway' => 'stripe',
            'transaction_id' => 'pi_refund_failure',
            'amount' => 80,
            'currency' => 'USD',
            'status' => 'completed',
        ]);

        $stripe = Mockery::mock(StripeRefundClient::class);
        $stripe->shouldReceive('refundPaymentIntent')
            ->once()
            ->andReturn(GatewayRefundResult::failure('Stripe refund was not settled.'));
        $this->app->instance(StripeRefundClient::class, $stripe);

        Sanctum::actingAs($admin);

        $this->postJson("/api/admin/invoices/{$invoice->id}/refund", [
            'amount' => '25.00',
            'reason' => 'Provider failure path',
        ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Stripe refund was not settled.');

        $invoice->refresh();

        $this->assertSame('paid', $invoice->status);
        $this->assertEquals('80.00', $invoice->total);
        $this->assertSame(0, InvoiceAdjustment::count());
        $this->assertDatabaseMissing('transactions', [
            'invoice_id' => $invoice->id,
            'amount' => '-25.00',
        ]);
    }

    public function test_credit_note_allocates_tax_proportionally(): void
    {
        $admin = $this->createAdmin();
        $client = User::factory()->create();
        $invoice = Invoice::create([
            'user_id' => $client->id,
            'status' => 'paid',
            'subtotal' => 100,
            'tax' => 10,
            'total' => 110,
            'currency' => 'USD',
            'due_date' => now()->addWeek()->toDateString(),
            'paid_at' => now(),
        ]);

        $this->actingAs($admin)
            ->from(route('admin.invoices.show', $invoice))
            ->post(route('admin.invoices.credit-notes.store', $invoice), [
                'amount' => '11.00',
                'reason' => 'Tax-bearing service credit',
            ])
            ->assertRedirect(route('admin.invoices.show', $invoice))
            ->assertSessionHas('status', 'Credit note recorded successfully.');

        $invoice->refresh();
        $adjustment = InvoiceAdjustment::sole();

        $this->assertEquals('90.00', $invoice->subtotal);
        $this->assertEquals('9.00', $invoice->tax);
        $this->assertEquals('99.00', $invoice->total);
        $this->assertEquals('-10.00', $adjustment->amount);
        $this->assertEquals('-1.00', $adjustment->tax);
        $this->assertEquals('-11.00', $adjustment->total_delta);
    }

    private function createAdmin(): User
    {
        $admin = User::factory()->create();

        Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $admin->assignRole('super-admin');

        return $admin;
    }

    private function createInvoice(User $user, float $total, string $status): Invoice
    {
        return Invoice::create([
            'user_id' => $user->id,
            'status' => $status,
            'subtotal' => $total,
            'tax' => 0,
            'total' => $total,
            'currency' => 'USD',
            'due_date' => now()->addWeek()->toDateString(),
            'paid_at' => $status === 'paid' ? now() : null,
        ]);
    }
}
