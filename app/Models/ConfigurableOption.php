<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConfigurableOption extends Model
{
    protected $guarded = [];

    public function group()
    {
        return $this->belongsTo(ConfigurableOptionGroup::class, 'configurable_option_group_id');
    }

    public function values()
    {
        return $this->hasMany(ConfigurableOptionValue::class)->orderBy('order');
    }
}
