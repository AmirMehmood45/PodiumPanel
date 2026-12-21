<?php

namespace App\Services;

use App\Models\AccountingLedgerEntry;
use App\Models\InvoiceAdjustment;
use App\Models\Transaction;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class AccountingLedgerService
{
    private const SETTLED_TRANSACTION_STATUSES = ['completed', 'success'];

    public function postTransaction(Transaction $transaction, string $event = 'transaction.settled'): Collection
    {
        if (! in_array($transaction->status, self::SETTLED_TRANSACTION_STATUSES, true)) {
            return collect();
        }

        $amount = $this->money((float) $transaction->amount);

        if ($amount === 0.0) {
            return collect();
        }

        $absoluteAmount = abs($amount);
        $assetAccount = 'asset:gateway:' . $transaction->gateway;
        $description = "Transaction {$transaction->transaction_id}";

        $lines = $amount > 0
            ? [
                $this->line($assetAccount, $absoluteAmount, 0.0),
                $this->line('accounts_receivable', 0.0, $absoluteAmount),
            ]
            : [
                $this->line('accounts_receivable', $absoluteAmount, 0.0),
                $this->line($assetAccount, 0.0, $absoluteAmount),
            ];

        return $this->post(
            sourceType: Transaction::class,
            sourceId: (int) $transaction->id,
            event: $event,
            userId: $transaction->user_id,
            invoiceId: $transaction->invoice_id,
            transactionId: $transaction->id,
            invoiceAdjustmentId: null,
            currency: $transaction->currency,
            description: $description,
            lines: $lines,
            metadata: [
                'gateway' => $transaction->gateway,
                'transaction_id' => $transaction->transaction_id,
                'status' => $transaction->status,
                'provider_status' => $transaction->provider_status,
                'refunded_transaction_id' => $transaction->refunded_transaction_id,
            ],
        );
    }

    public function postAdjustment(InvoiceAdjustment $adjustment): Collection
    {
        $total = $this->money((float) $adjustment->total_delta);

        if ($total === 0.0) {
            return collect();
        }

        $absoluteTotal = abs($total);
        $event = 'invoice_adjustment.' . $adjustment->type;
        $adjustmentAccount = 'invoice_adjustments:' . $adjustment->type;
        $description = ucfirst(str_replace('_', ' ', $adjustment->type)) . " for invoice #{$adjustment->invoice_id}";

        $lines = $total > 0
            ? [
                $this->line('accounts_receivable', $absoluteTotal, 0.0),
                $this->line($adjustmentAccount, 0.0, $absoluteTotal),
            ]
            : [
                $this->line($adjustmentAccount, $absoluteTotal, 0.0),
                $this->line('accounts_receivable', 0.0, $absoluteTotal),
            ];

        return $this->post(
            sourceType: InvoiceAdjustment::class,
            sourceId: (int) $adjustment->id,
            event: $event,
            userId: $adjustment->user_id,
            invoiceId: $adjustment->invoice_id,
            transactionId: null,
            invoiceAdjustmentId: $adjustment->id,
            currency: $adjustment->currency,
            description: $description,
            lines: $lines,
            metadata: [
                'type' => $adjustment->type,
                'amount' => (string) $adjustment->amount,
                'tax' => (string) $adjustment->tax,
                'total_delta' => (string) $adjustment->total_delta,
                'balance_after' => (string) $adjustment->balance_after,
                'reason' => $adjustment->reason,
            ],
        );
    }

    private function post(
        string $sourceType,
        int $sourceId,
        string $event,
        ?int $userId,
        ?int $invoiceId,
        ?int $transactionId,
        ?int $invoiceAdjustmentId,
        string $currency,
        string $description,
        array $lines,
        array $metadata,
    ): Collection {
        if (AccountingLedgerEntry::where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->where('event', $event)
            ->exists()) {
            return AccountingLedgerEntry::where('source_type', $sourceType)
                ->where('source_id', $sourceId)
                ->where('event', $event)
                ->orderBy('id')
                ->get();
        }

        $debits = $this->money((float) collect($lines)->sum('debit'));
        $credits = $this->money((float) collect($lines)->sum('credit'));

        if ($debits <= 0.0 || $debits !== $credits) {
            throw new InvalidArgumentException('Accounting ledger posting must be balanced.');
        }

        return DB::transaction(function () use (
            $sourceType,
            $sourceId,
            $event,
            $userId,
            $invoiceId,
            $transactionId,
            $invoiceAdjustmentId,
            $currency,
            $description,
            $lines,
            $metadata,
        ): Collection {
            $entries = collect();

            foreach ($lines as $line) {
                $entries->push(AccountingLedgerEntry::create([
                    'entry_uuid' => (string) Str::uuid(),
                    'posting_key' => $this->postingKey($sourceType, $sourceId, $event, $line['account']),
                    'user_id' => $userId,
                    'invoice_id' => $invoiceId,
                    'transaction_id' => $transactionId,
                    'invoice_adjustment_id' => $invoiceAdjustmentId,
                    'source_type' => $sourceType,
                    'source_id' => $sourceId,
                    'event' => $event,
                    'ledger_date' => now(),
                    'account' => $line['account'],
                    'debit' => $this->money($line['debit']),
                    'credit' => $this->money($line['credit']),
                    'currency' => strtoupper($currency),
                    'description' => $description,
                    'metadata' => $metadata,
                ]));
            }

            return $entries;
        });
    }

    private function line(string $account, float $debit, float $credit): array
    {
        return [
            'account' => $account,
            'debit' => $this->money($debit),
            'credit' => $this->money($credit),
        ];
    }

    private function postingKey(string $sourceType, int $sourceId, string $event, string $account): string
    {
        return hash('sha256', $sourceType . '|' . $sourceId . '|' . $event . '|' . $account);
    }

    private function money(float $amount): float
    {
        return round($amount, 2);
    }
}
