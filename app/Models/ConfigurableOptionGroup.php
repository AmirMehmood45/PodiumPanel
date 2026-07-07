<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConfigurableOptionGroup extends Model
{
    protected $guarded = [];

    public function options()
    {
        return $this->hasMany(ConfigurableOption::class)->orderBy('order');
    }

    public function products()
    {
        return $this->belongsToMany(Product::class, 'product_configurable_option_group');
    }
}
