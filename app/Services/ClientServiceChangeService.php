<?php

namespace App\Services;

use App\Models\ClientService;
use App\Models\ClientServiceChange;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class ClientServiceChangeService
{
    private const CYCLE_DAYS = [
        'monthly' => 30,
        'quarterly' => 90,
        'semi_annually' => 180,
        'annually' => 365,
        'biennially' => 730,
        'triennially' => 1095,
    ];

    public function __construct(
        private readonly BillingService $billing,
        private readonly ProvisioningService $provisioning,
        private readonly ModuleActionService $moduleActions,
    ) {
    }

    public function availableProductsFor(ClientService $service): Collection
    {
        return Product::with('pricings')
            ->where('is_active', true)
            ->where('pricing_type', 'recurring')
            ->where('type', $service->product->type)
            ->whereKeyNot($service->product_id)
            ->orderBy('name')
            ->get()
            ->filter(fn (Product $product): bool => $this->recurringAmount($product, $service->billing_cycle) !== null)
            ->values();
    }

    public function requestChange(ClientService $service, Product $targetProduct, User $actor): ClientServiceChange
    {
        $service->loadMissing(['product', 'user']);
        $targetProduct->loadMissing('pricings');

        $this->validateChange($service, $targetProduct);

        return DB::transaction(function () use ($service, $targetProduct, $actor): ClientServiceChange {
            $service = ClientService::whereKey($service->id)->lockForUpdate()->firstOrFail();

            $hasPendingChange = ClientServiceChange::where('client_service_id', $service->id)
                ->whereIn('status', [
                    ClientServiceChange::STATUS_PENDING_PAYMENT,
                    ClientServiceChange::STATUS_PROCESSING,
                ])
                ->exists();

            if ($hasPendingChange) {
                throw ValidationException::withMessages([
                    'product_id' => 'This service already has a package change in progress.',
                ]);
            }

            $quote = $this->quote($service, $targetProduct);
            $owner = User::findOrFail($service->user_id);

            $invoice = $quote['prorated_amount'] > 0
                ? $this->createProratedInvoice($owner, $service, $targetProduct, $quote)
                : $this->createNoChargeInvoice($owner, $service, $targetProduct, $quote);

            $change = ClientServiceChange::create([
                'client_service_id' => $service->id,
                'user_id' => $owner->id,
                'from_product_id' => $service->product_id,
                'to_product_id' => $targetProduct->id,
                'invoice_id' => $invoice->id,
                'status' => ClientServiceChange::STATUS_PENDING_PAYMENT,
                'billing_cycle' => $service->billing_cycle,
                'old_recurring_amount' => $quote['old_recurring_amount'],
                'new_recurring_amount' => $quote['new_recurring_amount'],
                'prorated_amount' => $quote['prorated_amount'],
                'remaining_days' => $quote['remaining_days'],
                'total_cycle_days' => $quote['total_cycle_days'],
            ]);

            if ($invoice->status === 'paid') {
                $this->processChange($change, $actor);
            }

            return $change->fresh(['invoice', 'toProduct', 'fromProduct']);
        });
    }

    public function processPaidInvoice(Invoice $invoice): void
    {
        ClientServiceChange::with(['service.product', 'toProduct'])
            ->where('invoice_id', $invoice->id)
            ->where('status', ClientServiceChange::STATUS_PENDING_PAYMENT)
            ->each(fn (ClientServiceChange $change) => $this->processChange($change));
    }

    public function quote(ClientService $service, Product $targetProduct): array
    {
        $oldAmount = round((float) $service->recurring_amount, 2);
        $newAmount = $this->recurringAmount($targetProduct, $service->billing_cycle);

        if ($newAmount === null) {
            throw ValidationException::withMessages([
                'product_id' => 'The selected product has no price for this billing cycle.',
            ]);
        }

        $totalDays = self::CYCLE_DAYS[$service->billing_cycle] ?? 0;
        $remainingDays = 0;

        if ($totalDays > 0 && $service->next_due_date) {
            $remainingDays = (int) max(0, min(
                $totalDays,
                now()->startOfDay()->diffInDays(Carbon::parse($service->next_due_date)->startOfDay(), false)
            ));
        }

        $delta = round($newAmount - $oldAmount, 2);
        $prorated = $totalDays > 0
            ? round(max(0, $delta) * ($remainingDays / $totalDays), 2)
            : 0.0;

        return [
            'old_recurring_amount' => $oldAmount,
            'new_recurring_amount' => $newAmount,
            'delta' => $delta,
            'prorated_amount' => $prorated,
            'remaining_days' => $remainingDays,
            'total_cycle_days' => $totalDays,
        ];
    }

    private function validateChange(ClientService $service, Product $targetProduct): void
    {
        if ($service->status !== 'active') {
            throw ValidationException::withMessages([
                'product_id' => 'Only active services can be upgraded or downgraded.',
            ]);
        }

        if (!array_key_exists($service->billing_cycle, self::CYCLE_DAYS)) {
            throw ValidationException::withMessages([
                'product_id' => 'Only recurring services can be upgraded or downgraded.',
            ]);
        }

        if ($service->product_id === $targetProduct->id) {
            throw ValidationException::withMessages([
                'product_id' => 'Choose a different package.',
            ]);
        }

        if (!$targetProduct->is_active || $targetProduct->pricing_type !== 'recurring') {
            throw ValidationException::withMessages([
                'product_id' => 'The selected package is not available.',
            ]);
        }

        if ($targetProduct->type !== $service->product->type) {
            throw ValidationException::withMessages([
                'product_id' => 'The selected package is not compatible with this service.',
            ]);
        }
    }

    private function createProratedInvoice(User $owner, ClientService $service, Product $targetProduct, array $quote): Invoice
    {
        return $this->billing->createInvoiceForItems($owner, [[
            'description' => $this->description($service, $targetProduct, $quote),
            'amount' => $quote['prorated_amount'],
            'product_id' => $targetProduct->id,
            'is_prorated' => true,
        ]], [
            'currency' => $this->currencyFor($targetProduct),
            'due_date' => now(),
        ]);
    }

    private function createNoChargeInvoice(User $owner, ClientService $service, Product $targetProduct, array $quote): Invoice
    {
        $invoice = Invoice::create([
            'user_id' => $owner->getOwnerId(),
            'status' => 'paid',
            'subtotal' => 0,
            'tax' => 0,
            'total' => 0,
            'currency' => $this->currencyFor($targetProduct),
            'due_date' => now(),
            'paid_at' => now(),
        ]);

        $invoice->items()->create([
            'description' => $this->description($service, $targetProduct, $quote) . ' (no charge)',
            'amount' => 0,
            'tax' => 0,
            'is_prorated' => true,
        ]);

        return $invoice;
    }

    private function processChange(ClientServiceChange $change, ?User $actor = null): bool
    {
        return DB::transaction(function () use ($change, $actor): bool {
            $change = ClientServiceChange::whereKey($change->id)->lockForUpdate()->firstOrFail();

            if ($change->status === ClientServiceChange::STATUS_COMPLETED) {
                return true;
            }

            if ($change->status !== ClientServiceChange::STATUS_PENDING_PAYMENT) {
                return false;
            }

            $change->update(['status' => ClientServiceChange::STATUS_PROCESSING]);

            $service = $change->service()->with(['product', 'server', 'user'])->lockForUpdate()->firstOrFail();
            $targetProduct = $change->toProduct()->firstOrFail();

            try {
                if (!$this->provisioning->changePackage($service, $targetProduct)) {
                    $this->failChange($change, $service, 'Provisioning adapter returned false', $actor);

                    return false;
                }

                $service->update([
                    'product_id' => $targetProduct->id,
                    'billing_cycle' => $change->billing_cycle,
                    'recurring_amount' => $change->new_recurring_amount,
                ]);

                $change->update([
                    'status' => ClientServiceChange::STATUS_COMPLETED,
                    'processed_at' => now(),
                    'failure_reason' => null,
                ]);

                $this->moduleActions->markCompleted($service, 'change_package');

                return true;
            } catch (\Throwable $e) {
                $this->failChange($change, $service, $e->getMessage(), $actor);

                return false;
            }
        });
    }

    private function failChange(ClientServiceChange $change, ClientService $service, string $reason, ?User $actor): void
    {
        $change->update([
            'status' => ClientServiceChange::STATUS_FAILED,
            'failed_at' => now(),
            'failure_reason' => $reason,
        ]);

        $this->moduleActions->recordFailure($service, 'change_package', $reason, $actor, 'service-change', [
            'service_change_id' => $change->id,
            'invoice_id' => $change->invoice_id,
            'target_product_id' => $change->to_product_id,
            'billing_cycle' => $change->billing_cycle,
            'new_recurring_amount' => (float) $change->new_recurring_amount,
        ]);

        Log::error("Failed to change package for service #{$service->id}: {$reason}");
    }

    private function recurringAmount(Product $product, string $billingCycle): ?float
    {
        $pricing = $product->pricings->first();

        if (!$pricing || !array_key_exists($billingCycle, self::CYCLE_DAYS)) {
            return null;
        }

        $amount = $pricing->{$billingCycle};

        return $amount === null ? null : round((float) $amount, 2);
    }

    private function description(ClientService $service, Product $targetProduct, array $quote): string
    {
        return "Prorated package change from {$service->product->name} to {$targetProduct->name} ({$quote['remaining_days']} days remaining)";
    }

    private function currencyFor(Product $product): string
    {
        return $product->pricings->first()?->currency_code
            ?? (Setting::where('key', 'currency_code')->value('value') ?? 'USD');
    }
}
