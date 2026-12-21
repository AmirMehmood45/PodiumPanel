<?php

namespace Tests\Unit;

use App\Models\ClientService;
use App\Services\ProvisioningService;
use App\Services\WhmProvisioningService;
use Mockery;
use PHPUnit\Framework\TestCase;

class ProvisioningServiceTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();

        parent::tearDown();
    }

    public function test_provisioning_service_delegates_to_whm_service(): void
    {
        $service = new ClientService(['id' => 123, 'status' => 'pending']);

        $whm = Mockery::mock(WhmProvisioningService::class);
        $whm->shouldReceive('provisionAccount')
            ->once()
            ->with($service)
            ->andReturnTrue();

        $provisioning = new ProvisioningService($whm);

        $this->assertTrue($provisioning->provisionAccount($service));
    }
}
