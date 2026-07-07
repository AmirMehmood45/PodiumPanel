<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    protected $guarded = [];

    protected $casts = [
        'metadata' => 'array',
    ];

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    public function refundedTransaction()
    {
        return $this->belongsTo(Transaction::class, 'refunded_transaction_id');
    }

    public function ledgerEntries()
    {
        return $this->hasMany(AccountingLedgerEntry::class);
    }

    public function getCurrencyAttribute($value)
    {
        return filled($value)
            ? $value
            : (\App\Models\Setting::where('key', 'currency_code')->value('value') ?? 'USD');
    }
}
