<?php

namespace Tests\Feature;

use Tests\TestCase;

class ScheduledAutomationSafetyTest extends TestCase
{
    public function test_scheduled_commands_have_overlap_and_single_server_guards(): void
    {
        $schedule = file_get_contents(base_path('routes/console.php'));

        foreach ([
            'uptime:check',
            'currency:update-rates',
            'domains:process-renewals',
            'tld:sync-pricing',
            'backup:clean',
            'backup:run',
            'whmcs:daily',
            'domains:sync',
        ] as $command) {
            $this->assertMatchesRegularExpression(
                "/Schedule::command\('" . preg_quote($command, '/') . "'\).*withoutOverlapping\(\d+\).*onOneServer\(\)/",
                $schedule,
                "Scheduled command [{$command}] must be overlap-safe and single-server guarded."
            );
        }
    }

    public function test_scheduled_automation_commands_iterate_large_datasets_in_chunks(): void
    {
        foreach ([
            app_path('Console/Commands/DailyAutomation.php'),
            app_path('Console/Commands/ProcessDomainRenewals.php'),
            app_path('Console/Commands/SyncDomains.php'),
            app_path('Console/Commands/CheckUptimeMonitors.php'),
            app_path('Console/Commands/ProcessBillingAutomation.php'),
        ] as $path) {
            $source = file_get_contents($path);

            $this->assertStringNotContainsString('->get();', $source, "Scheduled command [{$path}] must not eager-load all eligible rows.");
            $this->assertStringContainsString('->lazyById(100);', $source, "Scheduled command [{$path}] must use chunked lazy iteration.");
        }
    }
}
