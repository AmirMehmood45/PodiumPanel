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
