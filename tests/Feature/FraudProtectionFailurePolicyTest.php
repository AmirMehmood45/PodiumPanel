<?php

namespace Tests\Feature;

use App\Models\ClientService;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Services\FraudProtectionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use RuntimeException;
use Tests\TestCase;

class FraudProtectionFailurePolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_missing_maxmind_credentials_can_hold_order_for_manual_review(): void
    {
        Setting::create([
            'key' => 'fraud_failure_policy',
            'value' => 'manual_review',
        ]);

        $service = new class extends FraudProtectionService {
            protected function maxMindCredentials(): array
            {
                return [null, null];
            }
        };

        $result = $service->checkFraud($this->fakeRequest(), User::factory()->create());

        $this->assertFalse($result['is_fraud']);
        $this->assertTrue($result['requires_review']);
        $this->assertSame('manual_review', $result['policy']);
        $this->assertStringContainsString('credentials missing', $result['reason']);
    }

    public function test_maxmind_api_errors_can_fail_closed(): void
    {
        Setting::create([
            'key' => 'fraud_failure_policy',
            'value' => 'fail_closed',
        ]);

        $service = new class extends FraudProtectionService {
            protected function maxMindCredentials(): array
            {
                return ['12345', 'license-key'];
            }

            protected function createClient(int $accountId, string $licenseKey)
            {
                return new class {
                    public function withDevice(array $device): self
                    {
                        return $this;
                    }

                    public function withEmail(array $email): self
                    {
                        return $this;
                    }

                    public function score(): object
                    {
                        throw new RuntimeException('MaxMind unavailable');
                    }
                };
            }
        };

        $result = $service->checkFraud($this->fakeRequest(), User::factory()->create());

        $this->assertTrue($result['is_fraud']);
        $this->assertFalse($result['requires_review']);
        $this->assertSame('fail_closed', $result['policy']);
        $this->assertStringContainsString('fail-closed', $result['reason']);
    }

    public function test_service_order_is_not_created_when_fraud_policy_requires_manual_review(): void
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

        $this->app->instance(FraudProtectionService::class, new class extends FraudProtectionService {
            public function checkFraud(Request $request, User $user): array
            {
                return [
                    'is_fraud' => false,
                    'requires_review' => true,
                    'reason' => 'MaxMind API error. Order requires manual fraud review.',
                    'policy' => 'manual_review',
                ];
            }
        });

        $response = $this
            ->actingAs($user)
            ->from(route('client.services.create'))
            ->post(route('client.services.store'), [
                'product_id' => $product->id,
                'domain' => 'example.test',
                'billing_cycle' => 'free',
            ]);

        $response
            ->assertRedirect(route('client.services.create'))
            ->assertSessionHas('status', 'Order held for manual review: MaxMind API error. Order requires manual fraud review.');

        $this->assertSame(0, ClientService::count());
        $this->assertSame(0, Invoice::count());

        $order = Order::sole();
        $this->assertSame(Order::STATUS_PENDING_REVIEW, $order->status);
        $this->assertSame($user->id, $order->user_id);
        $this->assertSame($product->id, $order->product_id);
        $this->assertSame('example.test', $order->domain);
        $this->assertStringContainsString('manual fraud review', $order->fraud_reason);
    }

    private function fakeRequest(): Request
    {
        return Request::create('/client/services', 'POST', [], [], [], [
            'REMOTE_ADDR' => '203.0.113.10',
        ]);
    }
}
