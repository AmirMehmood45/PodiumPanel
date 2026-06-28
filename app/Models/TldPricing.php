<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TldPricing extends Model
{
    use HasFactory;

    protected $fillable = [
        'extension',
        'register_price',
        'renew_price',
        'transfer_price',
        'is_active',
    ];
}
