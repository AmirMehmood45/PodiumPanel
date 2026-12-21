<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SubAccountPermission extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'manage_services',
        'manage_invoices',
        'manage_tickets',
        'manage_funds',
    ];

    protected $casts = [
        'manage_services' => 'boolean',
        'manage_invoices' => 'boolean',
        'manage_tickets' => 'boolean',
        'manage_funds' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
