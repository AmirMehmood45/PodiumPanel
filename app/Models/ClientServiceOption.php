<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClientServiceOption extends Model
{
    protected $guarded = [];

    public function service()
    {
        return $this->belongsTo(ClientService::class, 'client_service_id');
    }

    public function option()
    {
        return $this->belongsTo(ConfigurableOption::class, 'configurable_option_id');
    }

    public function value()
    {
        return $this->belongsTo(ConfigurableOptionValue::class, 'configurable_option_value_id');
    }
}
