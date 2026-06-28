<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Currency extends Model
{
    protected $guarded = [];

    protected static function booted()
    {
        static::saved(function ($currency) {
            \Illuminate\Support\Facades\Cache::forget("currency_{$currency->code}");
            \Illuminate\Support\Facades\Cache::forget('currencies.all');
        });

        static::deleted(function ($currency) {
            \Illuminate\Support\Facades\Cache::forget("currency_{$currency->code}");
            \Illuminate\Support\Facades\Cache::forget('currencies.all');
        });
    }
}
