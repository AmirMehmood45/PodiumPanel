<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class Invoice extends Model implements Auditable
{
    use HasFactory, \OwenIt\Auditing\Auditable;

    private const SETTLED_TRANSACTION_STATUSES = ['completed', 'success'];

    protected $guarded = [];

    protected static function booted(): void
    {
        static::created(function (Invoice $invoice): void {
            if (blank($invoice->getRawOriginal('invoice_number'))) {
                $invoice->forceFill([
                    'invoice_number' => static::formatInvoiceNumber((int) $invoice->id),
                ])->saveQuietly();
            }
        });
    }

    public static function formatInvoiceNumber(int $id): string
    {
        return 'INV-' . str_pad((string) $id, 6, '0', STR_PAD_LEFT);
    }

    public function items()
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    public function adjustments()
    {
        return $this->hasMany(InvoiceAdjustment::class)->latest();
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function markPaid($paidAt = null): bool
    {
        $attributes = ['status' => 'paid'];

        if ($this->paid_at === null) {
            $attributes['paid_at'] = $paidAt ?? now();
        }

        return $this->update($attributes);
    }

    public function paidAmount(): float
    {
        $transactions = $this->relationLoaded('transactions')
            ? $this->transactions
            : $this->transactions()->whereIn('status', self::SETTLED_TRANSACTION_STATUSES)->get();

        return round((float) $transactions
            ->whereIn('status', self::SETTLED_TRANSACTION_STATUSES)
            ->sum('amount'), 2);
    }

    public function balanceDue(): float
    {
        return round(max(0, (float) $this->total - $this->paidAmount()), 2);
    }

    public function hasPartialPayment(): bool
    {
        return $this->paidAmount() > 0 && $this->balanceDue() > 0;
    }

    public function isFullySettled(): bool
    {
        return $this->balanceDue() <= 0;
    }

    public function getPaidAmountAttribute(): float
    {
        return $this->paidAmount();
    }

    public function getBalanceDueAttribute(): float
    {
        return $this->balanceDue();
    }

    public function markUnpaid(): bool
    {
        return $this->update([
            'status' => 'unpaid',
            'paid_at' => null,
        ]);
    }

    public function setBillingStatus(string $status): bool
    {
        return match ($status) {
            'paid' => $this->markPaid(),
            'unpaid' => $this->markUnpaid(),
            default => $this->update(['status' => $status]),
        };
    }

    public function getInvoiceNumberAttribute($value): ?string
    {
        if (is_string($value) && $value !== '') {
            return $value;
        }

        if ($this->exists && $this->id) {
            return static::formatInvoiceNumber((int) $this->id);
        }

        return $value;
    }

    public function getCurrencyAttribute($value)
    {
        return filled($value)
            ? $value
            : (\App\Models\Setting::where('key', 'currency_code')->value('value') ?? 'USD');
    }

    public function getSubtotalAttribute($value)
    {
        if ((float) $value <= 0 && $this->exists) {
            return $this->items->sum('amount');
        }
        return $value;
    }
}
