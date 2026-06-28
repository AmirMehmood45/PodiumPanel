<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class Invoice extends Model implements Auditable
{
    use HasFactory, \OwenIt\Auditing\Auditable;

    protected $guarded = [];

    public function items()
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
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

    public function getCurrencyAttribute($value)
    {
        return \App\Models\Setting::where('key', 'currency_code')->value('value') ?? $value;
    }

    public function getSubtotalAttribute($value)
    {
        if ((float) $value <= 0 && $this->exists) {
            return $this->items->sum('amount');
        }
        return $value;
    }
}
