<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use OwenIt\Auditing\Models\Audit;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminInvoiceManualPaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_record_full_manual_payment(): void
    {
        $admin = User::factory()->create();
        Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $admin->assignRole('super-admin');

        $client = User::factory()->create();
        $invoice = Invoice::create([
            'user_id' => $client->id,
            'invoice_number' => 'INV-MANUAL-001',
            'status' => 'unpaid',
            'subtotal' => 25,
            'tax' => 0,
            'total' => 25,
            'currency' => 'USD',
            'due_date' => now()->addWeek()->toDateString(),
        ]);

        $this->actingAs($admin)
            ->post(route('admin.invoices.payments.store', $invoice), [
                'amount' => '25.00',
                'gateway' => 'cash',
                'transaction_id' => 'CASH-FULL-001',
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Manual payment recorded successfully.');

        $invoice->refresh();

        $this->assertSame('paid', $invoice->status);
        $this->assertNotNull($invoice->paid_at);
        $this->assertDatabaseHas('transactions', [
            'user_id' => $client->id,
            'invoice_id' => $invoice->id,
            'gateway' => 'cash',
            'transaction_id' => 'CASH-FULL-001',
            'amount' => '25.00',
            'currency' => 'USD',
            'status' => 'completed',
        ]);
    }

    public function test_admin_can_record_partial_manual_payment_without_marking_invoice_paid(): void
    {
        $admin = User::factory()->create();
        Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $admin->assignRole('super-admin');

        $client = User::factory()->create();
        $invoice = Invoice::create([
            'user_id' => $client->id,
            'invoice_number' => 'INV-MANUAL-002',
            'status' => 'unpaid',
            'subtotal' => 25,
            'tax' => 0,
            'total' => 25,
            'currency' => 'USD',
            'due_date' => now()->addWeek()->toDateString(),
        ]);

        $this->actingAs($admin)
            ->from(route('admin.invoices.show', $invoice))
            ->post(route('admin.invoices.payments.store', $invoice), [
                'amount' => '10.00',
                'gateway' => 'cash',
                'transaction_id' => 'CASH-PARTIAL-001',
            ])
            ->assertRedirect(route('admin.invoices.show', $invoice))
            ->assertSessionHas('status', 'Partial manual payment recorded successfully.');

        $invoice->refresh();

        $this->assertSame('unpaid', $invoice->status);
        $this->assertNull($invoice->paid_at);
        $this->assertSame(10.00, $invoice->paidAmount());
        $this->assertSame(15.00, $invoice->balanceDue());
        $this->assertDatabaseHas('transactions', [
            'transaction_id' => 'CASH-PARTIAL-001',
            'invoice_id' => $invoice->id,
            'amount' => '10.00',
            'status' => 'completed',
        ]);
    }

    public function test_admin_second_partial_manual_payment_settles_invoice(): void
    {
        $admin = User::factory()->create();
        Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $admin->assignRole('super-admin');

        $client = User::factory()->create();
        $invoice = Invoice::create([
            'user_id' => $client->id,
            'invoice_number' => 'INV-MANUAL-003',
            'status' => 'unpaid',
            'subtotal' => 25,
            'tax' => 0,
            'total' => 25,
            'currency' => 'USD',
            'due_date' => now()->addWeek()->toDateString(),
        ]);

        $this->actingAs($admin)
            ->post(route('admin.invoices.payments.store', $invoice), [
                'amount' => '10.00',
                'gateway' => 'cash',
                'transaction_id' => 'CASH-PARTIAL-002',
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Partial manual payment recorded successfully.');

        $this->actingAs($admin)
            ->post(route('admin.invoices.payments.store', $invoice), [
                'amount' => '15.00',
                'gateway' => 'cash',
                'transaction_id' => 'CASH-FINAL-001',
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Manual payment recorded successfully.');

        $invoice->refresh();

        $this->assertSame('paid', $invoice->status);
        $this->assertNotNull($invoice->paid_at);
        $this->assertSame(25.00, $invoice->paidAmount());
        $this->assertSame(0.00, $invoice->balanceDue());
        $this->assertDatabaseHas('transactions', [
            'transaction_id' => 'CASH-PARTIAL-002',
            'invoice_id' => $invoice->id,
            'amount' => '10.00',
        ]);
        $this->assertDatabaseHas('transactions', [
            'transaction_id' => 'CASH-FINAL-001',
            'invoice_id' => $invoice->id,
            'amount' => '15.00',
        ]);
    }

    public function test_admin_manual_payment_rejects_overpayment_without_mutating_invoice(): void
    {
        $admin = User::factory()->create();
        Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $admin->assignRole('super-admin');

        $client = User::factory()->create();
        $invoice = Invoice::create([
            'user_id' => $client->id,
            'invoice_number' => 'INV-MANUAL-004',
            'status' => 'unpaid',
            'subtotal' => 25,
            'tax' => 0,
            'total' => 25,
            'currency' => 'USD',
            'due_date' => now()->addWeek()->toDateString(),
        ]);

        $this->actingAs($admin)
            ->from(route('admin.invoices.show', $invoice))
            ->post(route('admin.invoices.payments.store', $invoice), [
                'amount' => '30.00',
                'gateway' => 'cash',
                'transaction_id' => 'CASH-OVERPAY-001',
            ])
            ->assertRedirect(route('admin.invoices.show', $invoice))
            ->assertSessionHasErrors('amount');

        $invoice->refresh();

        $this->assertSame('unpaid', $invoice->status);
        $this->assertNull($invoice->paid_at);
        $this->assertSame(0.00, $invoice->paidAmount());
        $this->assertSame(25.00, $invoice->balanceDue());
        $this->assertDatabaseMissing('transactions', [
            'transaction_id' => 'CASH-OVERPAY-001',
        ]);
    }

    public function test_bank_transfer_receipt_is_pending_until_reconciled(): void
    {
        $admin = User::factory()->create();
        Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $admin->assignRole('super-admin');

        $client = User::factory()->create();
        $invoice = Invoice::create([
            'user_id' => $client->id,
            'invoice_number' => 'INV-BANK-PENDING-001',
            'status' => 'unpaid',
            'subtotal' => 25,
            'tax' => 0,
            'total' => 25,
            'currency' => 'USD',
            'due_date' => now()->addWeek()->toDateString(),
        ]);

        $this->actingAs($admin)
            ->from(route('admin.invoices.show', $invoice))
            ->post(route('admin.invoices.payments.store', $invoice), [
                'amount' => '25.00',
                'gateway' => 'bank_transfer',
                'transaction_id' => 'BANK-PENDING-001',
                'notes' => 'Receipt uploaded by client',
            ])
            ->assertRedirect(route('admin.invoices.show', $invoice))
            ->assertSessionHas('status', 'Bank transfer receipt recorded pending reconciliation.');

        $invoice->refresh();
        $transaction = Transaction::where('transaction_id', 'BANK-PENDING-001')->sole();

        $this->assertSame('unpaid', $invoice->status);
        $this->assertNull($invoice->paid_at);
        $this->assertSame(0.00, $invoice->paidAmount());
        $this->assertSame(25.00, $invoice->balanceDue());
        $this->assertSame('pending', $transaction->status);
        $this->assertSame('pending_reconciliation', $transaction->provider_status);
        $this->assertSame('Receipt uploaded by client', $transaction->metadata['notes']);

        $this->actingAs($admin)
            ->get(route('admin.invoices.show', $invoice))
            ->assertOk()
            ->assertSee('Bank transfer instructions')
            ->assertSee('pending reconciliation')
            ->assertSee(route('admin.invoices.payments.reconcile', [$invoice, $transaction]), false);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => "Bank transfer pending for Invoice #{$invoice->id}",
        ]);
        $this->assertTrue(Audit::where('auditable_type', Transaction::class)
            ->where('auditable_id', $transaction->id)
            ->where('event', 'created')
            ->exists());
    }

    public function test_admin_can_reconcile_pending_bank_transfer_and_settle_invoice(): void
    {
        $admin = User::factory()->create();
        Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $admin->assignRole('super-admin');

        $client = User::factory()->create();
        $invoice = Invoice::create([
            'user_id' => $client->id,
            'invoice_number' => 'INV-BANK-RECON-001',
            'status' => 'unpaid',
            'subtotal' => 25,
            'tax' => 0,
            'total' => 25,
            'currency' => 'USD',
            'due_date' => now()->addWeek()->toDateString(),
        ]);

        $this->actingAs($admin)
            ->post(route('admin.invoices.payments.store', $invoice), [
                'amount' => '25.00',
                'gateway' => 'bank_transfer',
                'transaction_id' => 'BANK-RECON-001',
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Bank transfer receipt recorded pending reconciliation.');

        $transaction = Transaction::where('transaction_id', 'BANK-RECON-001')->sole();

        $this->actingAs($admin)
            ->from(route('admin.invoices.show', $invoice))
            ->post(route('admin.invoices.payments.reconcile', [$invoice, $transaction]), [
                'notes' => 'Matched bank statement line 2026-07-04',
            ])
            ->assertRedirect(route('admin.invoices.show', $invoice))
            ->assertSessionHas('status', 'Bank transfer reconciled and invoice marked paid.');

        $invoice->refresh();
        $transaction->refresh();

        $this->assertSame('paid', $invoice->status);
        $this->assertNotNull($invoice->paid_at);
        $this->assertSame(25.00, $invoice->paidAmount());
        $this->assertSame(0.00, $invoice->balanceDue());
        $this->assertSame('completed', $transaction->status);
        $this->assertSame('reconciled', $transaction->provider_status);
        $this->assertSame($admin->id, $transaction->metadata['reconciled_by_admin_id']);
        $this->assertSame('Matched bank statement line 2026-07-04', $transaction->metadata['reconciliation_notes']);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => "Bank transfer reconciled for Invoice #{$invoice->id}",
        ]);
        $this->assertTrue(Audit::where('auditable_type', Transaction::class)
            ->where('auditable_id', $transaction->id)
            ->where('event', 'updated')
            ->exists());
    }
}
