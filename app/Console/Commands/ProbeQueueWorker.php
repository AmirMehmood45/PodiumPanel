<?php

namespace App\Console\Commands;

use App\Jobs\DeploymentQueueProbe;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class ProbeQueueWorker extends Command
{
    protected $signature = 'deploy:probe-queue
        {--timeout=30 : Seconds to wait for a queue worker to process the probe job}
        {--run-worker-once : Process one queued job in this process for local or staging smoke tests}';

    protected $description = 'Dispatch a harmless queue job and verify that a queue worker consumes it.';

    public function handle(): int
    {
        $connection = (string) config('queue.default');

        if (in_array($connection, ['sync', 'null'], true)) {
            $this->error('QUEUE_CONNECTION must use an asynchronous queue driver before probing workers.');

            return Command::FAILURE;
        }

        $token = (string) Str::uuid();
        $cacheKey = DeploymentQueueProbe::cacheKey($token);
        $timeout = max(1, (int) $this->option('timeout'));

        Cache::forget($cacheKey);

        DeploymentQueueProbe::dispatch($token);

        $this->info("Dispatched deployment queue probe {$token} on [{$connection}].");

        if ($this->option('run-worker-once')) {
            $this->call('queue:work', [
                'connection' => $connection,
                '--once' => true,
                '--stop-when-empty' => true,
                '--queue' => (string) config("queue.connections.{$connection}.queue", 'default'),
                '--tries' => 1,
            ]);
        }

        $deadline = microtime(true) + $timeout;

        do {
            if (Cache::has($cacheKey)) {
                Cache::forget($cacheKey);
                $this->info('Deployment queue probe completed.');

                return Command::SUCCESS;
            }

            usleep(250_000);
        } while (microtime(true) < $deadline);

        $this->error("Deployment queue probe timed out after {$timeout} seconds. Confirm a queue worker is running.");

        return Command::FAILURE;
    }
}
