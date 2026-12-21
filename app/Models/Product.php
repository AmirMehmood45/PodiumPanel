<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class Product extends Model implements Auditable
{
    use HasFactory, \OwenIt\Auditing\Auditable;

    protected $guarded = [];

    public function pricings()
    {
        return $this->hasMany(ProductPricing::class);
    }

    public function addons()
    {
        return $this->belongsToMany(ProductAddon::class);
    }

    public function configurableOptionGroups()
    {
        return $this->belongsToMany(ConfigurableOptionGroup::class, 'product_configurable_option_group');
    }

    protected static function booted()
    {
        static::saved(function ($product) {
            \Illuminate\Support\Facades\Cache::forget('products.active');
        });

        static::deleted(function ($product) {
            \Illuminate\Support\Facades\Cache::forget('products.active');
        });
    }
}
