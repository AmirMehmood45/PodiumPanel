<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\InvoiceAdjustment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use OwenIt\Auditing\Models\Audit;

class InvoiceAccountingService
{
    public function __construct(private readonly AccountingLedgerService $ledger)
    {
    }

    public function recordAdjustment(
        Invoice $invoice,
        float $amount,
        float $tax,
        string $reason,
        ?User $admin = null,
    ): InvoiceAdjustment {
        return DB::transaction(function () use ($invoice, $amount, $tax, $reason, $admin): InvoiceAdjustment {
            $invoice = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();

            if (! in_array($invoice->status, ['draft', 'unpaid'], true)) {
                throw new InvalidArgumentException('Only draft or unpaid invoices can be adjusted. Use a credit note for paid invoices.');
            }

            $amount = $this->money($amount);
            $tax = $this->money($tax);
            $totalDelta = $this->money($amount + $tax);

            if ($totalDelta === 0.0) {
                throw new InvalidArgumentException('Invoice adjustment amount cannot be zero.');
            }

            $balanceAfter = $this->money((float) $invoice->total + $totalDelta);
            $subtotalAfter = $this->money((float) $invoice->subtotal + $amount);
            $taxAfter = $this->money((float) $invoice->tax + $tax);

            if ($subtotalAfter < 0.0 || $taxAfter < 0.0 || $balanceAfter < 0.0) {
                throw new InvalidArgumentException('Invoice adjustment cannot make the invoice total negative.');
            }

            $adjustment = $this->createAdjustment(
                invoice: $invoice,
                type: InvoiceAdjustment::TYPE_ADJUSTMENT,
                amount: $amount,
                tax: $tax,
                reason: $reason,
                admin: $admin,
                balanceAfter: $balanceAfter,
            );

            $this->applyTotals($invoice, $amount, $tax, $balanceAfter);

            return $adjustment;
        });
    }

    public function voidInvoice(Invoice $invoice, string $reason, ?User $admin = null): InvoiceAdjustment
    {
        return DB::transaction(function () use ($invoice, $reason, $admin): InvoiceAdjustment {
            $invoice = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();

            if (! in_array($invoice->status, ['draft', 'unpaid'], true)) {
                throw new InvalidArgumentException('Only draft or unpaid invoices can be voided.');
            }

            $adjustment = $this->createAdjustment(
                invoice: $invoice,
                type: InvoiceAdjustment::TYPE_VOID,
                amount: -1 * $this->money((float) $invoice->subtotal),
                tax: -1 * $this->money((float) $invoice->tax),
                reason: $reason,
                admin: $admin,
                balanceAfter: 0.0,
            );

            $invoice->forceFill([
                'subtotal' => 0,
                'tax' => 0,
                'total' => 0,
                'status' => 'cancelled',
                'paid_at' => null,
            ])->save();

            return $adjustment;
        });
    }

    public function recordCreditNote(
        Invoice $invoice,
        float $amount,
        string $reason,
        ?User $admin = null,
        ?array $refundTransactions = null,
    ): InvoiceAdjustment {
        return DB::transaction(function () use ($invoice, $amount, $reason, $admin, $refundTransactions): InvoiceAdjustment {
            $invoice = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();

            if ($invoice->status !== 'paid') {
                throw new InvalidArgumentException('Only paid invoices can receive credit notes.');
            }

            $amount = $this->money($amount);

            if ($amount <= 0.0) {
                throw new InvalidArgumentException('Credit note amount must be greater than zero.');
            }

            if ($amount > $this->money((float) $invoice->total)) {
                throw new InvalidArgumentException('Credit note amount cannot exceed the current invoice total.');
            }

            $balanceAfter = $this->money((float) $invoice->total - $amount);
            [$subtotalCredit, $taxCredit] = $this->creditNoteAllocation($invoice, $amount);

            $adjustment = $this->createAdjustment(
                invoice: $invoice,
                type: InvoiceAdjustment::TYPE_CREDIT_NOTE,
                amount: -1 * $subtotalCredit,
                tax: -1 * $taxCredit,
                reason: $reason,
                admin: $admin,
                balanceAfter: $balanceAfter,
            );

        $this->recordRefundTransactions($invoice, $amount, $refundTransactions);

            $invoice->forceFill([
                'subtotal' => $this->money((float) $invoice->subtotal - $subtotalCredit),
                'tax' => $this->money((float) $invoice->tax - $taxCredit),
                'total' => $balanceAfter,
                'status' => $balanceAfter <= 0.0 ? 'refunded' : 'paid',
            ])->save();

            return $adjustment;
        });
    }

    private function recordRefundTransactions(Invoice $invoice, float $amount, ?array $refundTransactions): void
    {
        $refundTransactions ??= [[
            'gateway' => 'manual_refund',
            'transaction_id' => 'refund_' . $invoice->id . '_' . Str::lower(Str::random(12)),
            'amount' => -1 * $amount,
            'currency' => $invoice->currency,
            'status' => 'success',
            'provider_status' => 'manual',
            'metadata' => null,
            'refunded_transaction_id' => null,
        ]];

        $refundTotal = $this->money(abs((float) collect($refundTransactions)->sum('amount')));

        if ($refundTotal !== $this->money($amount)) {
            throw new InvalidArgumentException('Refund transaction total must match the credit note amount.');
        }

        foreach ($refundTransactions as $transaction) {
            $created = $invoice->transactions()->create([
                'user_id' => $invoice->user_id,
                'gateway' => $transaction['gateway'],
                'transaction_id' => $transaction['transaction_id'],
                'refunded_transaction_id' => $transaction['refunded_transaction_id'] ?? null,
                'amount' => $transaction['amount'],
                'currency' => $transaction['currency'] ?? $invoice->currency,
                'status' => $transaction['status'] ?? 'success',
                'provider_status' => $transaction['provider_status'] ?? null,
                'metadata' => $transaction['metadata'] ?? null,
            ]);
            $this->ledger->postTransaction($created);
        }
    }

    private function createAdjustment(
        Invoice $invoice,
        string $type,
        float $amount,
        float $tax,
        string $reason,
        ?User $admin,
        float $balanceAfter,
    ): InvoiceAdjustment {
        $adjustment = InvoiceAdjustment::create([
            'invoice_id' => $invoice->id,
            'user_id' => $invoice->user_id,
            'admin_id' => $admin?->id,
            'type' => $type,
            'amount' => $amount,
            'tax' => $tax,
            'total_delta' => $this->money($amount + $tax),
            'balance_after' => $this->money($balanceAfter),
            'currency' => $invoice->currency,
            'reason' => $reason,
        ]);

        $this->recordAdjustmentAudit($adjustment, $admin);
        $this->ledger->postAdjustment($adjustment);

        return $adjustment;
    }

    private function recordAdjustmentAudit(InvoiceAdjustment $adjustment, ?User $admin): void
    {
        if (Audit::where('auditable_type', InvoiceAdjustment::class)
            ->where('auditable_id', $adjustment->id)
            ->where('event', 'created')
            ->exists()) {
            return;
        }

        Audit::create([
            'user_type' => $admin ? User::class : null,
            'user_id' => $admin?->id,
            'event' => 'created',
            'auditable_type' => InvoiceAdjustment::class,
            'auditable_id' => $adjustment->id,
            'old_values' => [],
            'new_values' => $adjustment->only([
                'invoice_id',
                'user_id',
                'admin_id',
                'type',
                'amount',
                'tax',
                'total_delta',
                'balance_after',
                'currency',
                'reason',
            ]),
            'url' => request()?->fullUrl(),
            'ip_address' => request()?->ip(),
            'user_agent' => request()?->userAgent(),
        ]);
    }

    private function applyTotals(Invoice $invoice, float $amount, float $tax, float $total): void
    {
        $invoice->forceFill([
            'subtotal' => $this->money((float) $invoice->subtotal + $amount),
            'tax' => $this->money((float) $invoice->tax + $tax),
            'total' => $this->money($total),
        ])->save();
    }

    /**
     * Allocate a gross credit note against the current statement balance.
     *
     * @return array{0: float, 1: float}
     */
    private function creditNoteAllocation(Invoice $invoice, float $creditTotal): array
    {
        $currentTotal = $this->money((float) $invoice->total);

        if ($creditTotal >= $currentTotal) {
            return [
                $this->money((float) $invoice->subtotal),
                $this->money((float) $invoice->tax),
            ];
        }

        if ((float) $invoice->tax <= 0.0 || $currentTotal <= 0.0) {
            return [$creditTotal, 0.0];
        }

        $taxCredit = $this->money($creditTotal * ((float) $invoice->tax / $currentTotal));
        $subtotalCredit = $this->money($creditTotal - $taxCredit);

        return [$subtotalCredit, $taxCredit];
    }

    private function money(float $value): float
    {
        return round($value, 2);
    }
}
