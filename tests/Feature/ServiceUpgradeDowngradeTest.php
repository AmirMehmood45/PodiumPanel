<?php

namespace Tests\Feature;

use App\Models\ClientService;
use App\Models\ClientServiceChange;
use App\Models\ModuleAction;
use App\Models\Product;
use App\Models\ProductPricing;
use App\Models\User;
use App\Services\InvoicePaymentCompletionService;
use App\Services\ProvisioningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ServiceUpgradeDowngradeTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_service_page_renders_package_change_form(): void
    {
        [$client, $service, , $proPlan] = $this->createClientServiceFixture();

        $this->actingAs($client)
            ->get(route('client.services.show', $service))
            ->assertOk()
            ->assertSee('Change Package')
            ->assertSee(route('client.services.package-change', $service), false)
            ->assertSee($proPlan->name);
    }

    public function test_upgrade_request_creates_prorated_invoice_without_changing_package(): void
    {
        [$client, $service, $starterPlan, $proPlan] = $this->createClientServiceFixture();

        $this->actingAs($client)
            ->post(route('client.services.package-change', $service), [
                'product_id' => $proPlan->id,
            ])
            ->assertRedirect();

        $change = ClientServiceChange::with('invoice.items')->sole();

        $this->assertSame(ClientServiceChange::STATUS_PENDING_PAYMENT, $change->status);
        $this->assertSame($starterPlan->id, $service->fresh()->product_id);
        $this->assertSame(10.0, (float) $change->invoice->total);
        $this->assertSame('unpaid', $change->invoice->status);
        $this->assertTrue((bool) $change->invoice->items->first()->is_prorated);
        $this->assertNull($change->invoice->items->first()->related_service_id);
    }

    public function test_paid_upgrade_invoice_changes_whm_package_then_updates_local_service(): void
    {
        [$client, $service, , $proPlan] = $this->createClientServiceFixture();
        $change = $this->requestChange($client, $service, $proPlan);
        $invoice = $change->invoice;

        $provisioning = Mockery::mock(ProvisioningService::class);
        $provisioning->shouldReceive('changePackage')
            ->once()
            ->with(
                Mockery::on(fn (ClientService $value): bool => $value->id === $service->id),
                Mockery::on(fn (Product $value): bool => $value->id === $proPlan->id)
            )
            ->andReturnTrue();
        $provisioning->shouldNotReceive('provisionAccount');
        $this->app->instance(ProvisioningService::class, $provisioning);

        $completed = app(InvoicePaymentCompletionService::class)
            ->recordVerifiedPayment($invoice, 'stripe', 'upgrade_txn_1');

        $this->assertTrue($completed);
        $this->assertSame($proPlan->id, $service->fresh()->product_id);
        $this->assertSame(30.0, (float) $service->fresh()->recurring_amount);
        $this->assertSame(ClientServiceChange::STATUS_COMPLETED, $change->fresh()->status);
    }

    public function test_paid_upgrade_invoice_records_retryable_module_action_when_package_change_fails(): void
    {
        [$client, $service, $starterPlan, $proPlan] = $this->createClientServiceFixture();
        $change = $this->requestChange($client, $service, $proPlan);

        $provisioning = Mockery::mock(ProvisioningService::class);
        $provisioning->shouldReceive('changePackage')->once()->andReturnFalse();
        $this->app->instance(ProvisioningService::class, $provisioning);

        app(InvoicePaymentCompletionService::class)
            ->recordVerifiedPayment($change->invoice, 'stripe', 'upgrade_txn_failed');

        $this->assertSame($starterPlan->id, $service->fresh()->product_id);
        $this->assertSame(ClientServiceChange::STATUS_FAILED, $change->fresh()->status);
        $this->assertDatabaseHas('module_actions', [
            'client_service_id' => $service->id,
            'action' => 'change_package',
            'status' => ModuleAction::STATUS_FAILED,
            'source' => 'service-change',
            'last_error' => 'Provisioning adapter returned false',
        ]);
    }

    public function test_admin_can_retry_failed_package_change_module_action(): void
    {
        [$client, $service, , $proPlan] = $this->createClientServiceFixture();
        $change = $this->requestChange($client, $service, $proPlan);

        $provisioning = Mockery::mock(ProvisioningService::class);
        $provisioning->shouldReceive('changePackage')->once()->andReturnFalse();
        $this->app->instance(ProvisioningService::class, $provisioning);

        app(InvoicePaymentCompletionService::class)
            ->recordVerifiedPayment($change->invoice, 'stripe', 'upgrade_txn_retry');

        $moduleAction = ModuleAction::where('action', 'change_package')->sole();
        $admin = User::factory()->create();
        Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $admin->assignRole('super-admin');

        $retryProvisioning = Mockery::mock(ProvisioningService::class);
        $retryProvisioning->shouldReceive('changePackage')
            ->once()
            ->with(
                Mockery::on(fn (ClientService $value): bool => $value->id === $service->id),
                Mockery::on(fn (Product $value): bool => $value->id === $proPlan->id)
            )
            ->andReturnTrue();
        $this->app->instance(ProvisioningService::class, $retryProvisioning);

        $this->actingAs($admin)
            ->from(route('admin.services.show', $service))
            ->post(route('admin.module-actions.retry', $moduleAction))
            ->assertRedirect(route('admin.services.show', $service))
            ->assertSessionHas('status', 'Module action retried successfully.');

        $this->assertSame($proPlan->id, $service->fresh()->product_id);
        $this->assertSame(ClientServiceChange::STATUS_COMPLETED, $change->fresh()->status);
        $this->assertSame(ModuleAction::STATUS_COMPLETED, $moduleAction->fresh()->status);
    }

    public function test_no_charge_downgrade_creates_paid_invoice_and_changes_package_immediately(): void
    {
        [$client, $service, $starterPlan, $proPlan] = $this->createClientServiceFixture(currentProduct: 'pro');
        $service->update([
            'product_id' => $proPlan->id,
            'recurring_amount' => 30,
        ]);

        $provisioning = Mockery::mock(ProvisioningService::class);
        $provisioning->shouldReceive('changePackage')
            ->once()
            ->with(
                Mockery::on(fn (ClientService $value): bool => $value->id === $service->id),
                Mockery::on(fn (Product $value): bool => $value->id === $starterPlan->id)
            )
            ->andReturnTrue();
        $this->app->instance(ProvisioningService::class, $provisioning);

        $this->actingAs($client)
            ->post(route('client.services.package-change', $service), [
                'product_id' => $starterPlan->id,
            ])
            ->assertRedirect(route('client.services.show', $service))
            ->assertSessionHas('status', 'Package changed successfully.');

        $change = ClientServiceChange::with('invoice')->sole();

        $this->assertSame(ClientServiceChange::STATUS_COMPLETED, $change->status);
        $this->assertSame('paid', $change->invoice->status);
        $this->assertSame(0.0, (float) $change->invoice->total);
        $this->assertSame($starterPlan->id, $service->fresh()->product_id);
        $this->assertSame(10.0, (float) $service->fresh()->recurring_amount);
    }

    private function requestChange(User $client, ClientService $service, Product $targetProduct): ClientServiceChange
    {
        $this->actingAs($client)
            ->post(route('client.services.package-change', $service), [
                'product_id' => $targetProduct->id,
            ]);

        return ClientServiceChange::with('invoice')->sole();
    }

    private function createClientServiceFixture(string $currentProduct = 'starter'): array
    {
        $client = User::factory()->create();
        $starterPlan = $this->createProduct('Starter Hosting', 'starter_plan', 10);
        $proPlan = $this->createProduct('Pro Hosting', 'pro_plan', 30);
        $product = $currentProduct === 'pro' ? $proPlan : $starterPlan;

        $service = ClientService::create([
            'user_id' => $client->id,
            'product_id' => $product->id,
            'domain' => 'example.test',
            'status' => 'active',
            'billing_cycle' => 'monthly',
            'recurring_amount' => $currentProduct === 'pro' ? 30 : 10,
            'next_due_date' => now()->addDays(15)->toDateString(),
            'username' => 'exampleacct',
        ]);

        return [$client, $service, $starterPlan, $proPlan];
    }

    private function createProduct(string $name, string $package, float $monthly): Product
    {
        $product = Product::create([
            'name' => $name,
            'type' => 'hosting',
            'description' => $name,
            'pricing_type' => 'recurring',
            'require_domain' => true,
            'auto_setup' => 'payment',
            'is_active' => true,
            'whm_package' => $package,
        ]);

        ProductPricing::create([
            'product_id' => $product->id,
            'currency_code' => 'USD',
            'monthly' => $monthly,
            'quarterly' => $monthly * 3,
            'semi_annually' => $monthly * 6,
            'annually' => $monthly * 12,
            'biennially' => $monthly * 24,
            'triennially' => $monthly * 36,
        ]);

        return $product->fresh('pricings');
    }
}
