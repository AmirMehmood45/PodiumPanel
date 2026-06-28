<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuoteItem extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price' => 'decimal:2',
            'discount' => 'decimal:2',
            'is_taxable' => 'boolean',
        ];
    }

    public function quote()
    {
        return $this->belongsTo(Quote::class);
    }
}
