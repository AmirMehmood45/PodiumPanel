<?php

namespace App\Services;

use App\Models\ClientService;
use App\Models\Product;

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

    public function changePackage(ClientService $service, Product $product): bool
    {
        return (bool) $this->whmProvisioning->changePackage($service, $product);
    }
}
