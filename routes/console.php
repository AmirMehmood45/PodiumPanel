<?php

use Illuminate\Support\Facades\Schedule;
use Illuminate\Foundation\Console\ClosureCommand;

// Schedule the uptime monitor to run every 5 minutes
Schedule::command('uptime:check')->everyFiveMinutes()->withoutOverlapping(10)->onOneServer();
Schedule::command('currency:update-rates')->daily()->withoutOverlapping(60)->onOneServer();
Schedule::command('domains:process-renewals')->daily()->withoutOverlapping(120)->onOneServer();
Schedule::command('sync:tld-pricing')->daily()->withoutOverlapping(120)->onOneServer();

// Automated Platform Backups
Schedule::command('backup:clean')->daily()->at('01:00')->withoutOverlapping(120)->onOneServer();
Schedule::command('backup:run')->daily()->at('01:30')->withoutOverlapping(240)->onOneServer();

// Automated Billing & Suspensions
Schedule::command('whmcs:daily')->daily()->at('08:00')->withoutOverlapping(180)->onOneServer();
Schedule::command('billing:retry-failed-payments')->daily()->at('09:00')->withoutOverlapping(180)->onOneServer();
Schedule::command('domains:sync')->daily()->at('03:00')->withoutOverlapping(180)->onOneServer();
