<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

class AccountingLedgerEntry extends Model
{
    protected $guarded = [];

    protected $casts = [
        'ledger_date' => 'datetime',
        'metadata' => 'array',
    ];

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('Accounting ledger entries are immutable.');
        });

        static::deleting(function (): void {
            throw new LogicException('Accounting ledger entries are immutable.');
        });
    }

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    public function transaction()
    {
        return $this->belongsTo(Transaction::class);
    }

    public function invoiceAdjustment()
    {
        return $this->belongsTo(InvoiceAdjustment::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
