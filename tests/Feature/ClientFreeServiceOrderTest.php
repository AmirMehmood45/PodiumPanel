<?php

namespace Tests\Feature;

use App\Models\ClientService;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientFreeServiceOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_free_service_order_redirects_to_services_index(): void
    {
        $user = User::factory()->create();

        $product = Product::create([
            'name' => 'Free Hosting',
            'type' => 'hosting',
            'description' => 'Free starter hosting plan.',
            'pricing_type' => 'free',
            'require_domain' => false,
            'auto_setup' => 'manual',
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->post(route('client.services.store'), [
            'product_id' => $product->id,
            'domain' => 'example.test',
            'billing_cycle' => 'free',
        ]);

        $response
            ->assertRedirect(route('client.services.index'))
            ->assertSessionHas('status', 'Service ordered successfully!');

        $this->assertDatabaseHas(ClientService::class, [
            'user_id' => $user->id,
            'product_id' => $product->id,
            'domain' => 'example.test',
            'billing_cycle' => 'free',
            'recurring_amount' => '0.00',
        ]);

        $this->assertSame(0, Invoice::count());

        $order = Order::with('service')->sole();
        $this->assertSame($user->id, $order->user_id);
        $this->assertSame($product->id, $order->product_id);
        $this->assertSame(Order::STATUS_PENDING_SETUP, $order->status);
        $this->assertTrue($order->service->is(ClientService::sole()));
    }
}
