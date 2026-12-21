<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClientServiceAddon extends Model
{
    protected $guarded = [];

    public function service()
    {
        return $this->belongsTo(ClientService::class, 'client_service_id');
    }

    public function addon()
    {
        return $this->belongsTo(ProductAddon::class, 'product_addon_id');
    }
}
