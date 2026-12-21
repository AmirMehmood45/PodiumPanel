<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;

class DeploymentQueueProbe implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(public string $token)
    {
    }

    public function handle(): void
    {
        Cache::put(self::cacheKey($this->token), now()->toIso8601String(), now()->addMinutes(5));
    }

    public static function cacheKey(string $token): string
    {
        return "deployment-queue-probe:{$token}";
    }
}
