<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductPricing extends Model
{
    protected $guarded = [];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    protected static function booted()
    {
        static::saved(function ($pricing) {
            \Illuminate\Support\Facades\Cache::forget('products.active');
        });

        static::deleted(function ($pricing) {
            \Illuminate\Support\Facades\Cache::forget('products.active');
        });
    }

    public function getCurrencyCodeAttribute($value)
    {
        return filled($value)
            ? $value
            : (\App\Models\Setting::where('key', 'currency_code')->value('value') ?? 'USD');
    }
}
