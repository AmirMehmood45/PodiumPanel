<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ModuleAction extends Model
{
    public const STATUS_FAILED = 'failed';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_COMPLETED = 'completed';

    protected $guarded = [];

    protected $casts = [
        'payload' => 'array',
        'last_attempted_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function service()
    {
        return $this->belongsTo(ClientService::class, 'client_service_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
