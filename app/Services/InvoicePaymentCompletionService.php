<?php

namespace App\Services;

use App\Events\InvoicePaid;
use App\Models\Invoice;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class InvoicePaymentCompletionService
{
    public function __construct(private readonly ProvisioningService $provisioning)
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

            $invoice->markPaid();

            Transaction::create([
                'user_id' => $invoice->user_id,
                'invoice_id' => $invoice->id,
                'gateway' => $gateway,
                'transaction_id' => $transactionId,
                'amount' => $amount ?? $invoice->total,
                'currency' => $currency ?? $invoice->currency,
                'status' => 'completed',
            ]);

            return true;
        });

        if (!$completed) {
            return false;
        }

        $invoice = $invoice->fresh(['items.service']);
        $this->completePaidLifecycle($invoice);

        return true;
    }

    public function recordAccountCreditPayment(Invoice $invoice, User $user): bool
    {
        $completed = DB::transaction(function () use ($invoice, $user): bool {
            $invoice = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();

            if ($invoice->user_id !== $user->id || $invoice->status === 'paid') {
                return false;
            }

            $user = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            if ((float) $user->balance < (float) $invoice->total) {
                return false;
            }

            $user->decrement('balance', $invoice->total);
            $invoice->markPaid();

            Transaction::create([
                'user_id' => $invoice->user_id,
                'invoice_id' => $invoice->id,
                'gateway' => 'credit',
                'transaction_id' => $this->creditTransactionId($invoice),
                'amount' => $invoice->total,
                'currency' => $invoice->currency,
                'status' => 'completed',
            ]);

            return true;
        });

        if (!$completed) {
            return false;
        }

        $invoice = $invoice->fresh(['items.service']);
        $this->completePaidLifecycle($invoice);

        return true;
    }

    private function completePaidLifecycle(Invoice $invoice): void
    {
        $this->provisionPendingServices($invoice);

        event(new InvoicePaid($invoice));
    }

    private function creditTransactionId(Invoice $invoice): string
    {
        return 'CREDIT-' . $invoice->id . '-' . Str::uuid();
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
                } else {
                    Log::error("Provisioning failed for service #{$service->id}: provisioning service returned false");
                }
            } catch (\Exception $e) {
                Log::error("Provisioning failed for service #{$service->id}: " . $e->getMessage());
            }
        }
    }
}
