<?php

namespace App\Services;

use App\Events\InvoicePaid;
use App\Models\ActivityLog;
use App\Models\Invoice;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use OwenIt\Auditing\Models\Audit;

class InvoicePaymentCompletionService
{
    public function __construct(
        private readonly ProvisioningService $provisioning,
        private readonly OrderService $orders,
        private readonly ModuleActionService $moduleActions,
        private readonly ClientServiceChangeService $serviceChanges,
        private readonly WebhookEventService $webhooks,
        private readonly AccountingLedgerService $ledger,
    )
    {
    }

    public function recordVerifiedPayment(
        Invoice $invoice,
        string $gateway,
        string $transactionId,
        ?float $amount = null,
        ?string $currency = null,
    ): bool {
        if (trim($transactionId) === '') {
            return false;
        }

        if (Transaction::where('transaction_id', $transactionId)->exists()) {
            return false;
        }

        $completed = DB::transaction(function () use ($invoice, $gateway, $transactionId, $amount, $currency): bool {
            $invoice = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();

            if ($invoice->status === 'paid') {
                return false;
            }

            if (Transaction::where('transaction_id', $transactionId)->exists()) {
                return false;
            }

            $balanceDue = $this->invoiceBalanceDue($invoice);
            $paymentAmount = $this->money($amount ?? $balanceDue);

            if ($paymentAmount <= 0.0 || $paymentAmount > $balanceDue) {
                return false;
            }

            $transaction = Transaction::create([
                'user_id' => $invoice->user_id,
                'invoice_id' => $invoice->id,
                'gateway' => $gateway,
                'transaction_id' => $transactionId,
                'amount' => $paymentAmount,
                'currency' => $currency ?? $invoice->currency,
                'status' => 'completed',
            ]);
            $this->ledger->postTransaction($transaction);

            if ($this->money($balanceDue - $paymentAmount) <= 0.0) {
                $invoice->markPaid();
            }

            return true;
        });

        if (!$completed) {
            return false;
        }

        $invoice = $invoice->fresh(['items.service', 'transactions']);

        if ($invoice->status === 'paid' && $invoice->isFullySettled()) {
            $this->completePaidLifecycle($invoice);
        }

        return true;
    }

    public function recordPendingBankTransfer(
        Invoice $invoice,
        string $transactionId,
        float $amount,
        ?string $currency = null,
        ?User $admin = null,
        ?string $notes = null,
    ): ?Transaction {
        if (trim($transactionId) === '') {
            return null;
        }

        if (Transaction::where('transaction_id', $transactionId)->exists()) {
            return null;
        }

        return DB::transaction(function () use ($invoice, $transactionId, $amount, $currency, $admin, $notes): ?Transaction {
            $invoice = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();

            if ($invoice->status === 'paid') {
                return null;
            }

            if (Transaction::where('transaction_id', $transactionId)->exists()) {
                return null;
            }

            $balanceDue = $this->invoiceBalanceDue($invoice);
            $paymentAmount = $this->money($amount);

            if ($paymentAmount <= 0.0 || $paymentAmount > $balanceDue) {
                return null;
            }

            $transaction = Transaction::create([
                'user_id' => $invoice->user_id,
                'invoice_id' => $invoice->id,
                'gateway' => 'bank_transfer',
                'transaction_id' => trim($transactionId),
                'amount' => $paymentAmount,
                'currency' => $currency ?? $invoice->currency,
                'status' => 'pending',
                'provider_status' => 'pending_reconciliation',
                'metadata' => [
                    'submitted_by_admin_id' => $admin?->id,
                    'submitted_at' => now()->toIso8601String(),
                    'notes' => $notes,
                ],
            ]);

            $this->recordTransactionAudit($transaction, 'created', $admin);

            ActivityLog::create([
                'user_id' => $admin?->id,
                'action' => "Bank transfer pending for Invoice #{$invoice->id}",
                'description' => "Transaction {$transaction->transaction_id} recorded pending reconciliation.",
                'ip_address' => request()?->ip(),
                'user_agent' => request()?->userAgent(),
            ]);

            return $transaction;
        });
    }

    public function reconcilePendingBankTransfer(
        Transaction $transaction,
        ?User $admin = null,
        ?string $notes = null,
    ): bool {
        $completed = DB::transaction(function () use ($transaction, $admin, $notes): bool {
            $transaction = Transaction::whereKey($transaction->id)->lockForUpdate()->firstOrFail();

            if ($transaction->gateway !== 'bank_transfer' || $transaction->status !== 'pending') {
                return false;
            }

            $invoice = Invoice::whereKey($transaction->invoice_id)->lockForUpdate()->firstOrFail();

            if ($invoice->status === 'paid') {
                return false;
            }

            $balanceDue = $this->invoiceBalanceDue($invoice);
            $paymentAmount = $this->money((float) $transaction->amount);

            if ($paymentAmount <= 0.0 || $paymentAmount > $balanceDue) {
                return false;
            }

            $metadata = $transaction->metadata ?? [];
            $metadata['reconciled_by_admin_id'] = $admin?->id;
            $metadata['reconciled_at'] = now()->toIso8601String();
            $metadata['reconciliation_notes'] = $notes;

            $transaction->forceFill([
                'status' => 'completed',
                'provider_status' => 'reconciled',
                'metadata' => $metadata,
            ])->save();
            $this->ledger->postTransaction($transaction);

            $this->recordTransactionAudit($transaction, 'updated', $admin);

            if ($this->money($balanceDue - $paymentAmount) <= 0.0) {
                $invoice->markPaid();
            }

            ActivityLog::create([
                'user_id' => $admin?->id,
                'action' => "Bank transfer reconciled for Invoice #{$invoice->id}",
                'description' => "Transaction {$transaction->transaction_id} reconciled.",
                'ip_address' => request()?->ip(),
                'user_agent' => request()?->userAgent(),
            ]);

            return true;
        });

        if (! $completed) {
            return false;
        }

        $invoice = $transaction->invoice()->with(['items.service', 'transactions'])->firstOrFail();

        if ($invoice->status === 'paid' && $invoice->isFullySettled()) {
            $this->completePaidLifecycle($invoice);
        }

        return true;
    }

    public function recordAccountCreditPayment(Invoice $invoice, User $user, ?float $amount = null): bool
    {
        $completed = DB::transaction(function () use ($invoice, $user, $amount): bool {
            $invoice = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();

            if ($invoice->user_id !== $user->id || $invoice->status === 'paid') {
                return false;
            }

            $user = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $balanceDue = $this->invoiceBalanceDue($invoice);
            $paymentAmount = $this->money($amount ?? $balanceDue);

            if ($paymentAmount <= 0.0 || $paymentAmount > $balanceDue || (float) $user->balance < $paymentAmount) {
                return false;
            }

            $user->decrement('balance', $paymentAmount);

            $transaction = Transaction::create([
                'user_id' => $invoice->user_id,
                'invoice_id' => $invoice->id,
                'gateway' => 'credit',
                'transaction_id' => $this->creditTransactionId($invoice),
                'amount' => $paymentAmount,
                'currency' => $invoice->currency,
                'status' => 'completed',
            ]);
            $this->ledger->postTransaction($transaction);

            if ($this->money($balanceDue - $paymentAmount) <= 0.0) {
                $invoice->markPaid();
            }

            return true;
        });

        if (!$completed) {
            return false;
        }

        $invoice = $invoice->fresh(['items.service', 'transactions']);

        if ($invoice->status === 'paid' && $invoice->isFullySettled()) {
            $this->completePaidLifecycle($invoice);
        }

        return true;
    }

    private function completePaidLifecycle(Invoice $invoice): void
    {
        $this->serviceChanges->processPaidInvoice($invoice);
        $this->provisionPendingServices($invoice);
        $this->orders->syncInvoicePaid($invoice->fresh(['items.service', 'orders']));

        event(new InvoicePaid($invoice));
        $this->webhooks->publishInvoicePaid($invoice->fresh(['user', 'items', 'transactions']));
    }

    private function recordTransactionAudit(Transaction $transaction, string $event, ?User $admin): void
    {
        Audit::create([
            'user_type' => $admin ? User::class : null,
            'user_id' => $admin?->id,
            'event' => $event,
            'auditable_type' => Transaction::class,
            'auditable_id' => $transaction->id,
            'old_values' => [],
            'new_values' => $transaction->only([
                'invoice_id',
                'user_id',
                'gateway',
                'transaction_id',
                'amount',
                'currency',
                'status',
                'provider_status',
                'metadata',
            ]),
            'url' => request()?->fullUrl(),
            'ip_address' => request()?->ip(),
            'user_agent' => request()?->userAgent(),
        ]);
    }

    private function creditTransactionId(Invoice $invoice): string
    {
        return 'CREDIT-' . $invoice->id . '-' . Str::uuid();
    }

    private function invoiceBalanceDue(Invoice $invoice): float
    {
        $paid = (float) $invoice->transactions()
            ->whereIn('status', ['completed', 'success'])
            ->sum('amount');

        return $this->money(max(0, (float) $invoice->total - $paid));
    }

    private function money(float $amount): float
    {
        return round($amount, 2);
    }

    private function provisionPendingServices(Invoice $invoice): void
    {
        foreach ($invoice->items as $item) {
            $service = $item->service;

            if (!$service || $service->status !== 'pending') {
                continue;
            }

            try {
                if ($this->provisioning->provisionAccount($service)) {
                    $service->update(['status' => 'active']);
                    $this->moduleActions->markCompleted($service, 'provision');
                } else {
                    $error = 'Provisioning service returned false';
                    $this->moduleActions->recordFailure($service, 'provision', $error, null, 'payment-completion', [
                        'invoice_id' => $invoice->id,
                    ]);
                    Log::error("Provisioning failed for service #{$service->id}: {$error}");
                }
            } catch (\Exception $e) {
                $this->moduleActions->recordFailure($service, 'provision', $e->getMessage(), null, 'payment-completion', [
                    'invoice_id' => $invoice->id,
                ]);
                Log::error("Provisioning failed for service #{$service->id}: " . $e->getMessage());
            }
        }
    }
}
