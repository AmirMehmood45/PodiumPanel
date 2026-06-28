<?php

namespace Tests\Feature;

use App\Models\ClientService;
use Tests\TestCase;

class ClientServiceOrderReferenceTest extends TestCase
{
    public function test_client_services_do_not_reference_missing_order_model(): void
    {
        $this->assertFalse(method_exists(ClientService::class, 'order'));

        foreach ([
            app_path('Models/ClientService.php'),
            app_path('Console/Commands/DailyAutomation.php'),
        ] as $path) {
            $this->assertStringNotContainsString('Order::class', file_get_contents($path));
            $this->assertStringNotContainsString('->order()', file_get_contents($path));
        }
    }
}
