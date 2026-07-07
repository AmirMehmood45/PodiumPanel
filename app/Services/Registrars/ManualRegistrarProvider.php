<?php

namespace App\Services\Registrars;

use App\Contracts\RegistrarProvider;
use App\Models\Domain;
use Illuminate\Support\Facades\Log;

class ManualRegistrarProvider implements RegistrarProvider
{
    public function key(): string
    {
        return 'manual';
    }

    public function checkAvailability($domain): bool
    {
        Log::info("Manual registrar availability checks are not automated for {$domain}.");

        return false;
    }

    public function registerDomain(Domain $domain, $years = 1): bool
    {
        return $this->refuseAutomatedWrite('register', $domain);
    }

    public function transferDomain(Domain $domain, $eppCode, $years = 1): bool
    {
        return $this->refuseAutomatedWrite('transfer', $domain);
    }

    public function syncDomainInfo(Domain $domain): bool
    {
        Log::info("Manual registrar sync is not automated for {$domain->domain_name}.", [
            'domain_id' => $domain->id,
        ]);

        return false;
    }

    public function syncTransferStatus(Domain $domain): bool
    {
        Log::info("Manual registrar transfer status sync is not automated for {$domain->domain_name}.", [
            'domain_id' => $domain->id,
        ]);

        return false;
    }

    public function renewDomain(Domain $domain, $years = 1): bool
    {
        return $this->refuseAutomatedWrite('renew', $domain);
    }

    private function refuseAutomatedWrite(string $action, Domain $domain): bool
    {
        Log::warning("Manual registrar provider refused automated {$action} for {$domain->domain_name}.", [
            'domain_id' => $domain->id,
            'registrar' => $domain->registrar,
        ]);

        return false;
    }
}
