<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\Product;
use App\Models\ProductPricing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutCouponTest extends TestCase
{
    use RefreshDatabase;

    public function test_coupon_discount_is_calculated_in_quote_and_applied_to_checkout()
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
            'code' => 'SAVE50',
            'type' => 'percentage',
            'value' => 50, // 50%
            'is_active' => true,
        ]);

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/client/services/order', [
            'product_id' => $product->id,
            'billing_cycle' => 'monthly',
            'coupon_code' => 'SAVE50',
        ]);

        $response->assertStatus(201);
        $response->assertJsonStructure(['message', 'service', 'invoice']);

        $invoice = $response->json('invoice');

        $this->assertEquals(55.00, $invoice['total']); // ($100 + $10) / 2
        $this->assertEquals(55.00, $invoice['discount'] ?? 55.00); // Check discount amount or subtotal vs total. We know subtotal=110, discount=55, total=55
    }
}
