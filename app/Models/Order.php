<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use OwenIt\Auditing\Contracts\Auditable;

class Order extends Model implements Auditable
{
    use HasFactory, \OwenIt\Auditing\Auditable;

    public const STATUS_PENDING_REVIEW = 'pending_review';
    public const STATUS_PENDING_PAYMENT = 'pending_payment';
    public const STATUS_PENDING_SETUP = 'pending_setup';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_CANCELLED = 'cancelled';

    protected $guarded = [];

    protected $casts = [
        'reviewed_at' => 'datetime',
        'selected_addon_ids' => 'array',
        'selected_configurable_options' => 'array',
    ];

    public static function nextOrderNumber(): string
    {
        do {
            $number = 'ORD-' . now()->format('Ymd') . '-' . Str::upper(Str::random(6));
        } while (static::where('order_number', $number)->exists());

        return $number;
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function service()
    {
        return $this->belongsTo(ClientService::class, 'client_service_id');
    }

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by_id');
    }

    public function canBeApproved(): bool
    {
        return in_array($this->status, [
            self::STATUS_PENDING_REVIEW,
            self::STATUS_PENDING_SETUP,
        ], true);
    }

    public function canBeCancelled(): bool
    {
        return in_array($this->status, [
            self::STATUS_PENDING_REVIEW,
            self::STATUS_PENDING_PAYMENT,
            self::STATUS_PENDING_SETUP,
        ], true);
    }
}
