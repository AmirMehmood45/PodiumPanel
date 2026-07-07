<?php

namespace Tests\Feature;

use App\Models\ClientService;
use App\Models\Order;
use Tests\TestCase;

class ClientServiceOrderReferenceTest extends TestCase
{
    public function test_client_services_reference_real_order_model(): void
    {
        $this->assertTrue(class_exists(Order::class));
        $this->assertTrue(method_exists(ClientService::class, 'order'));
        $this->assertSame('pending_review', Order::STATUS_PENDING_REVIEW);
    }
}
