<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\Invoice;
use App\Models\TaxRule;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class BillingCalculator
{
    public function calculate(User $user, array $items, ?string $couponCode = null): array
    {
        $lines = collect($items)
            ->map(function (array $item): array {
                $amount = round((float) ($item['amount'] ?? 0), 2);

                return array_merge($item, [
                    'amount' => $amount,
                    'taxable' => (bool) ($item['taxable'] ?? true),
                    'product_id' => isset($item['product_id']) ? (int) $item['product_id'] : null,
                ]);
            })
            ->filter(fn (array $item): bool => $item['amount'] > 0)
            ->values();

        $subtotal = round($lines->sum('amount'), 2);
        $coupon = $this->validCoupon($user, $couponCode, $lines);
        $discount = $coupon ? $this->discountAmount($coupon, $lines) : 0.0;
        $taxableBase = max(0, round($lines->where('taxable', true)->sum('amount') - $discount, 2));
        $taxRate = $this->taxRateFor($user);
        $tax = round($taxableBase * ($taxRate / 100), 2);

        return [
            'items' => $lines->all(),
            'subtotal' => $subtotal,
            'discount' => $discount,
            'tax_rate' => $taxRate,
            'tax' => $tax,
            'total' => round(max(0, $subtotal - $discount + $tax), 2),
            'coupon' => $coupon,
        ];
    }

    public function taxRateFor(User $user): float
    {
        $country = strtoupper((string) ($user->country ?? ''));
        $state = strtoupper((string) ($user->state ?? ''));

        return (float) TaxRule::query()
            ->where('is_active', true)
            ->where(function ($query) use ($country) {
                $query->whereNull('country')
                    ->orWhere('country', '')
                    ->orWhereRaw('UPPER(country) = ?', ['ALL']);

                if ($country !== '') {
                    $query->orWhereRaw('UPPER(country) = ?', [$country]);
                }
            })
            ->where(function ($query) use ($state) {
                $query->whereNull('state')
                    ->orWhere('state', '');

                if ($state !== '') {
                    $query->orWhereRaw('UPPER(state) = ?', [$state]);
                }
            })
            ->sum('tax_rate');
    }

    public function recordCouponUse(?Coupon $coupon): void
    {
        if ($coupon) {
            $coupon->increment('uses');
        }
    }

    private function validCoupon(User $user, ?string $couponCode, Collection $items): ?Coupon
    {
        if (blank($couponCode)) {
            return null;
        }

        $code = Str::upper(trim((string) $couponCode));
        $today = now()->toDateString();

        $coupon = Coupon::query()
            ->where('is_active', true)
            ->whereRaw('UPPER(code) = ?', [$code])
            ->where(function ($query) use ($today) {
                $query->whereNull('start_date')->orWhereDate('start_date', '<=', $today);
            })
            ->where(function ($query) use ($today) {
                $query->whereNull('end_date')->orWhereDate('end_date', '>=', $today);
            })
            ->where(function ($query) {
                $query->whereNull('max_uses')->orWhereColumn('uses', '<', 'max_uses');
            })
            ->first();

        if (!$coupon || !$this->couponAppliesToItems($coupon, $items)) {
            return null;
        }

        if ($coupon->apply_once && $this->userHasUsedCoupon($user, $coupon)) {
            return null;
        }

        return $coupon;
    }

    private function couponAppliesToItems(Coupon $coupon, Collection $items): bool
    {
        $productIds = collect($coupon->applies_to_products ?: [])
            ->map(fn ($id): int => (int) $id)
            ->filter()
            ->values();

        if ($productIds->isEmpty()) {
            return true;
        }

        return $items
            ->pluck('product_id')
            ->filter()
            ->intersect($productIds)
            ->isNotEmpty();
    }

    private function discountAmount(Coupon $coupon, Collection $items): float
    {
        $eligibleSubtotal = $this->eligibleSubtotal($coupon, $items);

        if ($eligibleSubtotal <= 0) {
            return 0.0;
        }

        $discount = match ($coupon->type) {
            'percentage' => $eligibleSubtotal * ((float) $coupon->value / 100),
            'fixed' => (float) $coupon->value,
            default => 0,
        };

        return round(min($eligibleSubtotal, $discount), 2);
    }

    private function eligibleSubtotal(Coupon $coupon, Collection $items): float
    {
        $productIds = collect($coupon->applies_to_products ?: [])
            ->map(fn ($id): int => (int) $id)
            ->filter()
            ->values();

        if ($productIds->isEmpty()) {
            return (float) $items->sum('amount');
        }

        return (float) $items
            ->filter(fn (array $item): bool => in_array((int) ($item['product_id'] ?? 0), $productIds->all(), true))
            ->sum('amount');
    }

    private function userHasUsedCoupon(User $user, Coupon $coupon): bool
    {
        return Invoice::query()
            ->where('user_id', $user->getOwnerId())
            ->whereHas('items', function ($query) use ($coupon) {
                $query->where('description', 'Discount (' . Str::upper($coupon->code) . ')');
            })
            ->exists();
    }
}
