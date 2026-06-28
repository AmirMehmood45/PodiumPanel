<?php

use Illuminate\Support\Facades\Schedule;
use Illuminate\Foundation\Console\ClosureCommand;

// Schedule the uptime monitor to run every 5 minutes
Schedule::command('uptime:check')->everyFiveMinutes();
Schedule::command('currency:update-rates')->daily();
Schedule::command('domains:process-renewals')->daily();
Schedule::command('tld:sync-pricing')->daily();

// Automated Platform Backups
Schedule::command('backup:clean')->daily()->at('01:00');
Schedule::command('backup:run')->daily()->at('01:30');

// Automated Billing & Suspensions
Schedule::command('whmcs:daily')->daily()->at('08:00');
Schedule::command('domains:sync')->daily()->at('03:00');
