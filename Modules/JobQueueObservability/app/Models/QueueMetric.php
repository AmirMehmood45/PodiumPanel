<?php

namespace Modules\JobQueueObservability\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
// use Modules\JobQueueObservability\Database\Factories\QueueMetricFactory;

class QueueMetric extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [];

    // protected static function newFactory(): QueueMetricFactory
    // {
    //     // return QueueMetricFactory::new();
    // }
}
