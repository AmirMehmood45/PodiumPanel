<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Domain extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'domain_name',
        'registrar',
        'status',
        'transfer_status',
        'transfer_order_id',
        'transfer_years',
        'transfer_auth_code',
        'transfer_requested_at',
        'transfer_last_checked_at',
        'transfer_completed_at',
        'transfer_failure_reason',
        'transfer_metadata',
        'registration_date',
        'expiry_date',
        'auto_renew',
        'privacy_protection',
        'registrar_lock',
        'premium_dns',
        'nameservers',
        'recurring_amount',
    ];

    protected $casts = [
        'registration_date' => 'date',
        'expiry_date' => 'date',
        'transfer_auth_code' => 'encrypted',
        'transfer_requested_at' => 'datetime',
        'transfer_last_checked_at' => 'datetime',
        'transfer_completed_at' => 'datetime',
        'transfer_metadata' => 'array',
        'auto_renew' => 'boolean',
        'privacy_protection' => 'boolean',
        'registrar_lock' => 'boolean',
        'premium_dns' => 'boolean',
        'nameservers' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
