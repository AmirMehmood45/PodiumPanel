<?php

namespace App\Services;

use App\Models\ClientService;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(
        private readonly BillingService $billing,
        private readonly WebhookEventService $webhooks,
    )
    {
    }

    public function createReviewOrder(User $actor, Product $product, array $data, array $fraudCheck, ?string $ipAddress): Order
    {
        $quote = $this->quote($product, $data['billing_cycle'], $data);

        return Order::create([
            'user_id' => $actor->getOwnerId(),
            'product_id' => $product->id,
            'order_number' => Order::nextOrderNumber(),
            'total_amount' => $quote['total'],
            'status' => Order::STATUS_PENDING_REVIEW,
            'billing_cycle' => $data['billing_cycle'],
            'domain' => $data['domain'] ?? null,
            'coupon_code' => $data['coupon_code'] ?? null,
            'selected_addon_ids' => array_values($data['addons'] ?? []),
            'selected_configurable_options' => $data['configurable_options'] ?? [],
            'notes' => 'Held for fraud review.',
            'fraud_reason' => $fraudCheck['reason'] ?? 'Manual fraud review required.',
            'ip_address' => $ipAddress,
        ]);
    }

    public function placeOrder(User $actor, Product $product, array $data, ?string $ipAddress, ?Order $order = null): Order
    {
        return DB::transaction(function () use ($actor, $product, $data, $ipAddress, $order): Order {
            $owner = User::findOrFail($actor->getOwnerId());
            $quote = $this->quote($product, $data['billing_cycle'], $data);

            $service = ClientService::create([
                'user_id' => $owner->id,
                'product_id' => $product->id,
                'domain' => $data['domain'] ?? null,
                'status' => 'pending',
                'billing_cycle' => $data['billing_cycle'],
                'recurring_amount' => $quote['recurring_amount'],
                'next_due_date' => now(),
            ]);

            $invoice = null;
            $this->persistServiceConfiguration($service, $data, $quote);

            if ($quote['total'] > 0) {
                $invoice = $this->createOrderInvoice($owner, $product, $service, $data, $quote);
            }

            $attributes = [
                'user_id' => $owner->id,
                'product_id' => $product->id,
                'client_service_id' => $service->id,
                'invoice_id' => $invoice?->id,
                'total_amount' => $invoice ? $invoice->total : 0,
                'status' => $invoice ? Order::STATUS_PENDING_PAYMENT : Order::STATUS_PENDING_SETUP,
                'payment_method' => $data['payment_method'] ?? null,
                'billing_cycle' => $data['billing_cycle'],
                'domain' => $data['domain'] ?? null,
                'coupon_code' => $data['coupon_code'] ?? null,
                'selected_addon_ids' => array_values($data['addons'] ?? []),
                'selected_configurable_options' => $data['configurable_options'] ?? [],
                'ip_address' => $ipAddress,
            ];

            if ($order) {
                $order->update($attributes);

                return $order->fresh(['user', 'product', 'service', 'invoice']);
            }

            return Order::create($attributes + [
                'order_number' => Order::nextOrderNumber(),
            ]);
        });
    }

    public function approve(Order $order, User $reviewer): Order
    {
        $previousStatus = $order->status;

        $approved = DB::transaction(function () use ($order, $reviewer): Order {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($order->status === Order::STATUS_PENDING_REVIEW) {
                $product = Product::findOrFail($order->product_id);

                $approved = $this->placeOrder($order->user, $product, [
                    'billing_cycle' => $order->billing_cycle,
                    'domain' => $order->domain,
                    'coupon_code' => $order->coupon_code,
                    'addons' => $order->selected_addon_ids ?? [],
                    'configurable_options' => $order->selected_configurable_options ?? [],
                ], $order->ip_address, $order);

                $approved->forceFill([
                    'reviewed_at' => now(),
                    'reviewed_by_id' => $reviewer->id,
                ])->save();

                return $approved->fresh(['user', 'product', 'service', 'invoice']);
            }

            if ($order->status === Order::STATUS_PENDING_SETUP) {
                $order->update([
                    'status' => Order::STATUS_ACTIVE,
                    'reviewed_at' => now(),
                    'reviewed_by_id' => $reviewer->id,
                ]);

                if ($order->service && $order->service->status === 'pending') {
                    $order->service->update(['status' => 'active']);
                }
            }

            return $order->fresh(['user', 'product', 'service', 'invoice']);
        });

        if ($previousStatus !== $approved->status && in_array($previousStatus, [
            Order::STATUS_PENDING_REVIEW,
            Order::STATUS_PENDING_SETUP,
        ], true)) {
            $this->webhooks->publishOrderApproved($approved);
        }

        return $approved;
    }

    public function cancel(Order $order, User $reviewer): Order
    {
        $previousStatus = $order->status;

        $cancelled = DB::transaction(function () use ($order, $reviewer): Order {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (! $order->canBeCancelled()) {
                return $order;
            }

            $order->update([
                'status' => Order::STATUS_CANCELLED,
                'reviewed_at' => now(),
                'reviewed_by_id' => $reviewer->id,
            ]);

            if ($order->invoice && $order->invoice->status !== 'paid') {
                $order->invoice->update(['status' => 'cancelled']);
            }

            if ($order->service && $order->service->status === 'pending') {
                $order->service->update(['status' => 'cancelled']);
            }

            return $order->fresh(['user', 'product', 'service', 'invoice']);
        });

        if ($previousStatus !== Order::STATUS_CANCELLED && $cancelled->status === Order::STATUS_CANCELLED) {
            $this->webhooks->publishOrderCancelled($cancelled);
        }

        return $cancelled;
    }

    public function syncInvoicePaid(Invoice $invoice): void
    {
        $invoice->loadMissing(['items.service', 'orders']);

        foreach ($invoice->orders as $order) {
            if ($order->status !== Order::STATUS_PENDING_PAYMENT) {
                continue;
            }

            $hasPendingService = $invoice->items->contains(
                fn ($item): bool => $item->service && $item->service->status === 'pending'
            );

            $order->update([
                'status' => $hasPendingService ? Order::STATUS_PENDING_SETUP : Order::STATUS_ACTIVE,
            ]);
        }
    }

    private function createOrderInvoice(User $owner, Product $product, ClientService $service, array $data, array $quote): Invoice
    {
        $lineItems = [];

        if ($quote['amount'] > 0) {
            $lineItems[] = [
                'description' => $product->name . ' - ' . ucfirst($data['billing_cycle']),
                'amount' => $quote['amount'],
                'related_service_id' => $service->id,
                'product_id' => $product->id,
            ];
        }

        foreach ($quote['addon_items'] as $item) {
            if ($item['amount'] <= 0) {
                continue;
            }

            $lineItems[] = [
                'description' => 'Addon: ' . $item['name'],
                'amount' => $item['amount'],
                'related_service_id' => $service->id,
                'product_id' => $product->id,
            ];
        }

        if ($quote['setup_fee'] > 0) {
            $lineItems[] = [
                'description' => 'Setup Fee',
                'amount' => $quote['setup_fee'],
                'product_id' => $product->id,
            ];
        }

        foreach ($quote['addon_setup_items'] as $item) {
            if ($item['amount'] <= 0) {
                continue;
            }

            $lineItems[] = [
                'description' => 'Addon Setup: ' . $item['name'],
                'amount' => $item['amount'],
                'product_id' => $product->id,
            ];
        }

        foreach ($quote['option_items'] as $item) {
            if ($item['amount'] <= 0) {
                continue;
            }

            $lineItems[] = [
                'description' => 'Configurable Option: ' . $item['name'],
                'amount' => $item['amount'],
                'related_service_id' => $service->id,
                'product_id' => $product->id,
            ];
        }

        return $this->billing->createInvoiceForItems(
            $owner,
            $lineItems,
            [
                'currency' => $quote['currency'],
                'due_date' => now(),
            ],
            $data['coupon_code'] ?? null,
        );
    }

    private function quote(Product $product, string $billingCycle, array $data = []): array
    {
        $product->loadMissing([
            'pricings',
            'addons',
            'configurableOptionGroups.options.values',
        ]);

        $pricing = $product->pricings->first();
        $amount = 0.0;
        $setupFee = 0.0;
        $addonItems = [];
        $addonSetupItems = [];
        $optionItems = [];

        if ($product->pricing_type !== 'free' && $pricing) {
            if ($product->pricing_type === 'recurring') {
                $amount = (float) $pricing->{$billingCycle};
            } elseif ($product->pricing_type === 'one-time') {
                $amount = (float) $pricing->monthly;
            }

            $setupFee = (float) ($pricing->setup_fee ?? 0);
        }

        $selectedAddons = $this->selectedAddons($product, $data['addons'] ?? []);
        foreach ($selectedAddons as $addon) {
            $addonAmount = $addon->priceForCycle($billingCycle);
            $addonItems[] = [
                'id' => $addon->id,
                'name' => $addon->name,
                'amount' => $addonAmount,
            ];
            $addonSetupItems[] = [
                'id' => $addon->id,
                'name' => $addon->name,
                'amount' => (float) $addon->setup_fee,
            ];
            $amount += $addonAmount;
            $setupFee += (float) $addon->setup_fee;
        }

        $selectedValues = $this->selectedOptionValues($product, $data['configurable_options'] ?? []);
        foreach ($selectedValues as $value) {
            $optionAmount = $value->priceForCycle($billingCycle);
            $optionItems[] = [
                'option_id' => $value->configurable_option_id,
                'value_id' => $value->id,
                'name' => $value->option->name . ': ' . $value->name,
                'amount' => $optionAmount,
            ];
            $amount += $optionAmount;
        }

        $total = $amount + $setupFee;
        $discount = 0.0;

        if (!empty($data['coupon_code'])) {
            $user = auth()->user() ?? (isset($data['user_id']) ? User::find($data['user_id']) : null);
            if ($user) {
                // Determine taxable items to pass to BillingCalculator
                $itemsForCalculator = [
                    [
                        'description' => $product->name,
                        'amount' => $amount,
                        'product_id' => $product->id,
                        'taxable' => true,
                    ]
                ];

                if ($setupFee > 0) {
                    $itemsForCalculator[] = [
                        'description' => 'Setup Fee',
                        'amount' => $setupFee,
                        'product_id' => $product->id,
                        'taxable' => true,
                    ];
                }

                $calculator = app(BillingCalculator::class);
                $calculation = $calculator->calculate($user, $itemsForCalculator, $data['coupon_code']);
                $discount = $calculation['discount'];
                $total = $calculation['total'];
            }
        }

        return [
            'amount' => $amount - collect($addonItems)->sum('amount') - collect($optionItems)->sum('amount'),
            'setup_fee' => $setupFee - collect($addonSetupItems)->sum('amount'),
            'recurring_amount' => $amount,
            'addon_items' => $addonItems,
            'addon_setup_items' => $addonSetupItems,
            'option_items' => $optionItems,
            'discount' => $discount,
            'total' => $total,
            'currency' => $pricing->currency_code ?? (Setting::where('key', 'currency_code')->value('value') ?? 'USD'),
        ];
    }

    private function selectedAddons(Product $product, array $ids)
    {
        $requested = collect($ids)->filter()->map(fn ($id): int => (int) $id)->unique()->values();

        if ($requested->isEmpty()) {
            return collect();
        }

        $addons = $product->addons->whereIn('id', $requested);

        if ($addons->count() !== $requested->count()) {
            throw ValidationException::withMessages([
                'addons' => 'One or more selected addons are not available for this product.',
            ]);
        }

        return $addons->values();
    }

    private function selectedOptionValues(Product $product, array $selections)
    {
        $availableOptions = $product->configurableOptionGroups
            ->flatMap(fn ($group) => $group->options)
            ->keyBy('id');
        $values = collect();

        foreach ($selections as $optionId => $valueId) {
            if (! $availableOptions->has((int) $optionId)) {
                throw ValidationException::withMessages([
                    'configurable_options' => 'One or more selected options are not available for this product.',
                ]);
            }

            $option = $availableOptions[(int) $optionId];
            $value = $option->values->firstWhere('id', (int) $valueId);

            if (! $value) {
                throw ValidationException::withMessages([
                    'configurable_options' => 'One or more selected option values are invalid.',
                ]);
            }

            $values->push($value->loadMissing('option'));
        }

        return $values;
    }

    private function persistServiceConfiguration(ClientService $service, array $data, array $quote): void
    {
        foreach ($quote['addon_items'] as $item) {
            $service->addons()->create([
                'product_addon_id' => $item['id'],
                'status' => 'active',
                'recurring_amount' => $item['amount'],
                'billing_cycle' => $data['billing_cycle'],
                'next_due_date' => now(),
            ]);
        }

        foreach ($quote['option_items'] as $item) {
            $service->configurableOptions()->create([
                'configurable_option_id' => $item['option_id'],
                'configurable_option_value_id' => $item['value_id'],
            ]);
        }
    }
}
