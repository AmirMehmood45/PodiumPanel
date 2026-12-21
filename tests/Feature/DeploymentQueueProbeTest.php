<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeploymentQueueProbeTest extends TestCase
{
    use RefreshDatabase;

    public function test_queue_probe_rejects_synchronous_queue_driver(): void
    {
        config(['queue.default' => 'sync']);

        $this->artisan('deploy:probe-queue', ['--timeout' => 1])
            ->expectsOutput('QUEUE_CONNECTION must use an asynchronous queue driver before probing workers.')
            ->assertExitCode(1);
    }

    public function test_queue_probe_passes_when_a_database_worker_consumes_the_job(): void
    {
        config([
            'cache.default' => 'array',
            'queue.default' => 'database',
            'queue.connections.database.queue' => 'deployment-probes',
        ]);

        $this->artisan('deploy:probe-queue', [
            '--timeout' => 5,
            '--run-worker-once' => true,
        ])
            ->expectsOutputToContain('Dispatched deployment queue probe')
            ->expectsOutput('Deployment queue probe completed.')
            ->assertExitCode(0);

        $this->assertDatabaseCount('jobs', 0);
    }

    public function test_queue_probe_fails_when_no_worker_consumes_the_job(): void
    {
        config([
            'cache.default' => 'array',
            'queue.default' => 'database',
            'queue.connections.database.queue' => 'deployment-probes',
        ]);

        $this->artisan('deploy:probe-queue', ['--timeout' => 1])
            ->expectsOutputToContain('Dispatched deployment queue probe')
            ->expectsOutput('Deployment queue probe timed out after 1 seconds. Confirm a queue worker is running.')
            ->assertExitCode(1);

        $this->assertDatabaseCount('jobs', 1);
    }
}
