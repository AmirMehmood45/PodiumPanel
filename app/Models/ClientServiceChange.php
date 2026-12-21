<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClientServiceChange extends Model
{
    public const STATUS_PENDING_PAYMENT = 'pending_payment';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_FAILED = 'failed';
    public const STATUS_CANCELLED = 'cancelled';

    protected $guarded = [];

    protected $casts = [
        'processed_at' => 'datetime',
        'failed_at' => 'datetime',
    ];

    public function service()
    {
        return $this->belongsTo(ClientService::class, 'client_service_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function fromProduct()
    {
        return $this->belongsTo(Product::class, 'from_product_id');
    }

    public function toProduct()
    {
        return $this->belongsTo(Product::class, 'to_product_id');
    }

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }
}
