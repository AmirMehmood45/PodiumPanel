<?php

namespace Tests\Feature;

use App\Models\ClientService;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Product;
use App\Models\User;
use App\Services\ProvisioningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class DailyAutomationTest extends TestCase
{
    use RefreshDatabase;

    public function test_daily_automation_dry_run_does_not_generate_invoice_or_call_provisioning(): void
    {
        $service = $this->createBillableService([
            'next_due_date' => now()->addDays(10)->toDateString(),
        ]);

        $provisioning = Mockery::mock(ProvisioningService::class);
        $provisioning->shouldNotReceive('suspendAccount');
        $provisioning->shouldNotReceive('terminateAccount');

        $this->app->instance(ProvisioningService::class, $provisioning);

        $this->artisan('whmcs:daily --dry-run')
            ->expectsOutput("[Dry Run] Would generate invoice for Service #{$service->id}")
            ->assertExitCode(0);

        $this->assertDatabaseCount('invoices', 0);
        $this->assertDatabaseCount('invoice_items', 0);
        $this->assertSame('active', $service->fresh()->status);
    }

    public function test_daily_automation_generates_renewal_invoice_using_current_invoice_schema(): void
    {
        $service = $this->createBillableService([
            'recurring_amount' => 25,
            'next_due_date' => now()->addDays(10)->toDateString(),
        ]);

        $this->app->instance(ProvisioningService::class, Mockery::mock(ProvisioningService::class));

        $this->artisan('whmcs:daily')
            ->expectsOutputToContain('Generated Invoice #')
            ->assertExitCode(0);

        $invoice = Invoice::query()->sole();

        $this->assertSame($service->user_id, $invoice->user_id);
        $this->assertSame('unpaid', $invoice->status);
        $this->assertEquals(25, $invoice->subtotal);
        $this->assertEquals(25, $invoice->total);
        $this->assertEquals($service->next_due_date, $invoice->due_date);

        $this->assertDatabaseHas('invoice_items', [
            'invoice_id' => $invoice->id,
            'related_service_id' => $service->id,
            'amount' => 25,
        ]);
    }

    public function test_daily_automation_does_not_duplicate_unpaid_service_invoice(): void
    {
        $service = $this->createBillableService([
            'next_due_date' => now()->addDays(10)->toDateString(),
        ]);

        $invoice = Invoice::create([
            'user_id' => $service->user_id,
            'status' => 'unpaid',
            'subtotal' => 10,
            'tax' => 0,
            'total' => 10,
            'currency' => 'USD',
            'due_date' => $service->next_due_date,
        ]);

        InvoiceItem::create([
            'invoice_id' => $invoice->id,
            'description' => 'Existing renewal',
            'amount' => 10,
            'tax' => 0,
            'related_service_id' => $service->id,
        ]);

        $this->app->instance(ProvisioningService::class, Mockery::mock(ProvisioningService::class));

        $this->artisan('whmcs:daily')->assertExitCode(0);

        $this->assertDatabaseCount('invoices', 1);
        $this->assertDatabaseCount('invoice_items', 1);
    }

    private function createBillableService(array $attributes = []): ClientService
    {
        $user = User::factory()->create();
        $product = Product::create([
            'name' => 'Starter Hosting',
            'type' => 'hosting',
            'description' => 'Starter plan',
        ]);

        return ClientService::create(array_merge([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'domain' => 'example.test',
            'status' => 'active',
            'billing_cycle' => 'monthly',
            'recurring_amount' => 10,
            'next_due_date' => now()->addDays(10)->toDateString(),
        ], $attributes));
    }
}
