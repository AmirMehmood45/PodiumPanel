<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class ClientService extends Model implements Auditable
{
    use HasFactory, \OwenIt\Auditing\Auditable;

    protected $guarded = [];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function cancellation()
    {
        return $this->hasOne(Cancellation::class)->latestOfMany();
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function server()
    {
        return $this->belongsTo(Server::class);
    }

    public function uptimeMonitors()
    {
        return $this->hasMany(UptimeMonitor::class);
    }

    public function monitors()
    {
        return $this->hasMany(UptimeMonitor::class);
    }

    public function order()
    {
        return $this->hasOne(Order::class);
    }

    public function addons()
    {
        return $this->hasMany(ClientServiceAddon::class);
    }

    public function moduleActions()
    {
        return $this->hasMany(ModuleAction::class);
    }

    public function serviceChanges()
    {
        return $this->hasMany(ClientServiceChange::class);
    }

    public function configurableOptions()
    {
        return $this->hasMany(ClientServiceOption::class);
    }
}
