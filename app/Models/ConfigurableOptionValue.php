<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConfigurableOptionValue extends Model
{
    protected $guarded = [];

    public function option()
    {
        return $this->belongsTo(ConfigurableOption::class, 'configurable_option_id');
    }

    public function priceForCycle(string $billingCycle): float
    {
        return match ($billingCycle) {
            'annually' => (float) $this->pricing_annually,
            'biennially' => (float) $this->pricing_annually * 2,
            'triennially' => (float) $this->pricing_annually * 3,
            'quarterly' => (float) $this->pricing_monthly * 3,
            'semi_annually' => (float) $this->pricing_monthly * 6,
            default => (float) $this->pricing_monthly,
        };
    }
}
