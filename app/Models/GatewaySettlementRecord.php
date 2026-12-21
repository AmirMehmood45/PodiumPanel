<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GatewaySettlementRecord extends Model
{
    protected $guarded = [];

    protected $casts = [
        'amount' => 'decimal:2',
        'local_amount' => 'decimal:2',
        'variance' => 'decimal:2',
        'settled_at' => 'datetime',
        'imported_at' => 'datetime',
        'raw_payload' => 'array',
    ];

    public function importedBy()
    {
        return $this->belongsTo(User::class, 'imported_by_user_id');
    }

    public function matchedTransaction()
    {
        return $this->belongsTo(Transaction::class, 'matched_transaction_id');
    }
}
