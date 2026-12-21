<?php

namespace App\Services;

use App\Models\GatewaySettlementRecord;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class GatewaySettlementImportService
{
    private const SETTLED_TRANSACTION_STATUSES = ['completed', 'success'];

    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    public function import(array $rows, ?User $admin = null): Collection
    {
        if ($rows === []) {
            throw new InvalidArgumentException('Settlement import must include at least one row.');
        }

        return DB::transaction(function () use ($rows, $admin): Collection {
            return collect($rows)
                ->map(fn (array $row): GatewaySettlementRecord => $this->upsertRecord($row, $admin))
                ->values();
        });
    }

    private function upsertRecord(array $row, ?User $admin): GatewaySettlementRecord
    {
        $gateway = $this->requiredString($row, 'gateway');
        $providerEventId = $this->requiredString($row, 'provider_event_id');
        $providerTransactionId = $this->requiredString($row, 'provider_transaction_id');
        $type = strtolower($this->stringValue($row['type'] ?? 'payment')) ?: 'payment';
        $amount = $this->money((float) $this->requiredString($row, 'amount'));
        $currency = strtoupper($this->requiredString($row, 'currency'));
        $settledAt = $this->dateValue($row['settled_at'] ?? null);

        $transaction = Transaction::query()
            ->where('gateway', $gateway)
            ->where('transaction_id', $providerTransactionId)
            ->first();

        $localAmount = $transaction ? $this->money((float) $transaction->amount) : null;
        $variance = $transaction ? $this->money($localAmount - $amount) : $this->money(0 - $amount);
        $status = $this->status($transaction, $currency, $variance);

        return GatewaySettlementRecord::updateOrCreate(
            [
                'gateway' => $gateway,
                'provider_event_id' => $providerEventId,
            ],
            [
                'provider_transaction_id' => $providerTransactionId,
                'type' => $type,
                'amount' => $amount,
                'currency' => $currency,
                'settled_at' => $settledAt,
                'imported_at' => now(),
                'imported_by_user_id' => $admin?->id,
                'matched_transaction_id' => $transaction?->id,
                'local_amount' => $localAmount,
                'variance' => $variance,
                'reconciliation_status' => $status,
                'raw_payload' => $row,
            ],
        );
    }

    private function status(?Transaction $transaction, string $currency, float $variance): string
    {
        if (! $transaction) {
            return 'missing_local';
        }

        if (strtoupper($transaction->currency) !== $currency) {
            return 'currency_mismatch';
        }

        if (! in_array($transaction->status, self::SETTLED_TRANSACTION_STATUSES, true)) {
            return 'pending_local';
        }

        if (abs($variance) >= 0.01) {
            return 'amount_mismatch';
        }

        return 'matched';
    }

    private function requiredString(array $row, string $key): string
    {
        $value = $this->stringValue($row[$key] ?? null);

        if ($value === '') {
            throw new InvalidArgumentException("Settlement import row is missing {$key}.");
        }

        return $value;
    }

    private function stringValue(mixed $value): string
    {
        return trim((string) $value);
    }

    private function dateValue(mixed $value): ?Carbon
    {
        $date = $this->stringValue($value);

        return $date === '' ? null : Carbon::parse($date);
    }

    private function money(float $amount): float
    {
        return round($amount, 2);
    }
}
