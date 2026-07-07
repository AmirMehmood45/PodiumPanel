<?php

namespace Tests\Feature;

use App\Models\AccountingLedgerEntry;
use App\Models\Invoice;
use App\Models\InvoiceAdjustment;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AccountingLedgerTest extends TestCase
{
    use RefreshDatabase;

    public function test_invoice_payments_credit_notes_and_refunds_post_balanced_ledger_entries(): void
    {
        $admin = $this->createAdmin();
        $client = User::factory()->create();
        $invoice = $this->createInvoice($client, 100, 'unpaid');

        $this->actingAs($admin)
            ->post(route('admin.invoices.payments.store', $invoice), [
                'amount' => '100.00',
                'gateway' => 'cash',
                'transaction_id' => 'CASH-LEDGER-001',
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Manual payment recorded successfully.');

        $payment = Transaction::where('transaction_id', 'CASH-LEDGER-001')->sole();

        $this->assertBalancedLedgerSource(Transaction::class, $payment->id, 'transaction.settled', 100.00);
        $this->assertDatabaseHas('accounting_ledger_entries', [
            'transaction_id' => $payment->id,
            'account' => 'asset:gateway:cash',
            'debit' => '100.00',
            'credit' => '0.00',
        ]);
        $this->assertDatabaseHas('accounting_ledger_entries', [
            'transaction_id' => $payment->id,
            'account' => 'accounts_receivable',
            'debit' => '0.00',
            'credit' => '100.00',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.invoices.credit-notes.store', $invoice), [
                'amount' => '25.00',
                'reason' => 'Service credit',
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Credit note recorded successfully.');

        $adjustment = InvoiceAdjustment::where('type', InvoiceAdjustment::TYPE_CREDIT_NOTE)->sole();
        $refund = Transaction::where('gateway', 'manual_refund')->sole();

        $this->assertBalancedLedgerSource(InvoiceAdjustment::class, $adjustment->id, 'invoice_adjustment.credit_note', 25.00);
        $this->assertBalancedLedgerSource(Transaction::class, $refund->id, 'transaction.settled', 25.00);
        $this->assertSame(6, AccountingLedgerEntry::count());
    }

    public function test_pending_bank_transfer_posts_no_ledger_until_reconciled(): void
    {
        $admin = $this->createAdmin();
        $client = User::factory()->create();
        $invoice = $this->createInvoice($client, 75, 'unpaid');

        $this->actingAs($admin)
            ->post(route('admin.invoices.payments.store', $invoice), [
                'amount' => '75.00',
                'gateway' => 'bank_transfer',
                'transaction_id' => 'BANK-LEDGER-001',
                'notes' => 'Statement pending',
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Bank transfer receipt recorded pending reconciliation.');

        $transaction = Transaction::where('transaction_id', 'BANK-LEDGER-001')->sole();

        $this->assertSame('pending', $transaction->status);
        $this->assertSame(0, AccountingLedgerEntry::count());

        $this->actingAs($admin)
            ->post(route('admin.invoices.payments.reconcile', [$invoice, $transaction]), [
                'notes' => 'Statement matched',
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Bank transfer reconciled and invoice marked paid.');

        $transaction->refresh();

        $this->assertSame('completed', $transaction->status);
        $this->assertBalancedLedgerSource(Transaction::class, $transaction->id, 'transaction.settled', 75.00);
        $this->assertDatabaseHas('accounting_ledger_entries', [
            'transaction_id' => $transaction->id,
            'account' => 'asset:gateway:bank_transfer',
            'debit' => '75.00',
            'credit' => '0.00',
        ]);
    }

    public function test_ledger_entries_are_immutable(): void
    {
        $admin = $this->createAdmin();
        $client = User::factory()->create();
        $invoice = $this->createInvoice($client, 20, 'unpaid');

        $this->actingAs($admin)
            ->post(route('admin.invoices.payments.store', $invoice), [
                'amount' => '20.00',
                'gateway' => 'cash',
                'transaction_id' => 'CASH-IMMUTABLE-001',
            ])
            ->assertRedirect();

        $entry = AccountingLedgerEntry::firstOrFail();

        $this->expectException(LogicException::class);
        $entry->update(['description' => 'Changed after posting']);
    }

    public function test_ledger_reconciliation_exports_match_settled_transactions(): void
    {
        $admin = $this->createAdmin();
        $client = User::factory()->create();
        $invoice = $this->createInvoice($client, 60, 'unpaid');

        $this->actingAs($admin)
            ->post(route('admin.invoices.payments.store', $invoice), [
                'amount' => '60.00',
                'gateway' => 'cash',
                'transaction_id' => 'CASH-EXPORT-001',
            ])
            ->assertRedirect();

        $this->actingAs($admin)
            ->get(route('admin.reports.index'))
            ->assertOk()
            ->assertSee('Ledger Reconciliation')
            ->assertSee(route('admin.reports.export', ['report' => 'ledger']), false)
            ->assertSee(route('admin.reports.export', ['report' => 'ledger_reconciliation']), false);

        $reconciliationCsv = $this->actingAs($admin)
            ->get(route('admin.reports.export', ['report' => 'ledger_reconciliation']))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8')
            ->streamedContent();

        $this->assertStringContainsString('Gateway,Currency,"Transaction Net","Ledger Net",Variance', $reconciliationCsv);
        $this->assertStringContainsString('cash,USD,60.00,60.00,0.00', $reconciliationCsv);

        $ledgerCsv = $this->actingAs($admin)
            ->get(route('admin.reports.export', ['report' => 'ledger']))
            ->assertOk()
            ->streamedContent();

        $this->assertStringContainsString('"Entry UUID",Invoice,Source,Event,Account,Debit,Credit,Currency,Description', $ledgerCsv);
        $this->assertStringContainsString('asset:gateway:cash,60.00,0.00,USD,"Transaction CASH-EXPORT-001"', $ledgerCsv);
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

    private function assertBalancedLedgerSource(string $sourceType, int $sourceId, string $event, float $expectedTotal): void
    {
        $entries = AccountingLedgerEntry::where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->where('event', $event)
            ->get();

        $this->assertCount(2, $entries);
        $this->assertSame($expectedTotal, round((float) $entries->sum('debit'), 2));
        $this->assertSame($expectedTotal, round((float) $entries->sum('credit'), 2));
    }
}
