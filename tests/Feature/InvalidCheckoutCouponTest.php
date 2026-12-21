<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\Product;
use App\Models\ProductPricing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvalidCheckoutCouponTest extends TestCase
{
    use RefreshDatabase;

    public function test_expired_coupon_is_rejected_in_checkout()
    {
        $user = User::factory()->create();

        $product = Product::create([
            'name' => 'Test Product',
            'type' => 'hosting',
            'pricing_type' => 'recurring',
            'is_active' => true,
        ]);

        ProductPricing::create([
            'product_id' => $product->id,
            'currency_code' => 'USD',
            'monthly' => 100.00,
            'setup_fee' => 10.00,
        ]);

        $coupon = Coupon::create([
            'code' => 'EXPIRED',
            'type' => 'percentage',
            'value' => 50,
            'is_active' => true,
            'end_date' => now()->subDay(),
        ]);

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/client/services/order', [
            'product_id' => $product->id,
            'billing_cycle' => 'monthly',
            'coupon_code' => 'EXPIRED',
        ]);

        $response->assertStatus(201);
        $response->assertJsonStructure(['message', 'service', 'invoice']);

        $invoice = $response->json('invoice');

        $this->assertEquals(110.00, $invoice['total']);
        $this->assertEquals(0.00, $invoice['discount'] ?? 0.00);
    }
}
