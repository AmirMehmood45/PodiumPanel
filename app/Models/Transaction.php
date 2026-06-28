<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    protected $guarded = [];

    public function getCurrencyAttribute($value)
    {
        return filled($value)
            ? $value
            : (\App\Models\Setting::where('key', 'currency_code')->value('value') ?? 'USD');
    }
}
