<?php

namespace App\Services;

use App\Models\ClientService;

class ProvisioningService
{
    public function __construct(
        protected WhmProvisioningService $whmProvisioning
    ) {
    }

    public function provisionAccount(ClientService $service): bool
    {
        return (bool) $this->whmProvisioning->provisionAccount($service);
    }

    public function suspendAccount(ClientService $service, string $reason = 'Overdue Invoice'): bool
    {
        return (bool) $this->whmProvisioning->suspendAccount($service, $reason);
    }

    public function unsuspendAccount(ClientService $service): bool
    {
        return (bool) $this->whmProvisioning->unsuspendAccount($service);
    }

    public function terminateAccount(ClientService $service): bool
    {
        return (bool) $this->whmProvisioning->terminateAccount($service);
    }
}
