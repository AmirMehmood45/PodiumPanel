<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;
use OwenIt\Auditing\Contracts\Auditable;

class InvoiceAdjustment extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;

    public const TYPE_ADJUSTMENT = 'adjustment';
    public const TYPE_VOID = 'void';
    public const TYPE_CREDIT_NOTE = 'credit_note';

    protected $guarded = [];

    protected $casts = [
        'metadata' => 'array',
    ];

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('Invoice adjustments are immutable.');
        });

        static::deleting(function (): void {
            throw new LogicException('Invoice adjustments are immutable.');
        });
    }

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function admin()
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    public function ledgerEntries()
    {
        return $this->hasMany(AccountingLedgerEntry::class);
    }
}
