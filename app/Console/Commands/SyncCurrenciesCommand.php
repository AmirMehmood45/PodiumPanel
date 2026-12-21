<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('sync:currencies')]
#[Description('Alias for currency:update-rates to maintain API compatibility with WHMCS scripts')]
class SyncCurrenciesCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->call('currency:update-rates');
    }
}
