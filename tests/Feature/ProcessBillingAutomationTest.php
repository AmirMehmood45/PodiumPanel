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

class ProcessBillingAutomationTest extends TestCase
{
    use RefreshDatabase;

    public function test_billing_automation_suspends_overdue_active_service_after_successful_provisioning(): void
    {
        [$invoice, $service] = $this->createOverdueServiceInvoice();

        $provisioning = Mockery::mock(ProvisioningService::class);
        $provisioning->shouldReceive('suspendAccount')
            ->once()
            ->with(
                Mockery::on(fn (ClientService $value) => $value->is($service)),
                'Overdue Invoice #' . $invoice->id
            )
            ->andReturnTrue();

        $this->app->instance(ProvisioningService::class, $provisioning);

        $this->artisan('billing:automation')
            ->expectsOutput("Suspended Service #{$service->id} due to unpaid Invoice #{$invoice->id}")
            ->assertExitCode(0);

        $this->assertSame('suspended', $service->fresh()->status);
    }

    public function test_billing_automation_does_not_suspend_service_when_provisioning_fails(): void
    {
        [$invoice, $service] = $this->createOverdueServiceInvoice();

        $provisioning = Mockery::mock(ProvisioningService::class);
        $provisioning->shouldReceive('suspendAccount')
            ->once()
            ->with(
                Mockery::on(fn (ClientService $value) => $value->is($service)),
                'Overdue Invoice #' . $invoice->id
            )
            ->andReturnFalse();

        $this->app->instance(ProvisioningService::class, $provisioning);

        $this->artisan('billing:automation')
            ->expectsOutput("Failed to suspend service #{$service->id}")
            ->assertExitCode(0);

        $this->assertSame('active', $service->fresh()->status);
        $this->assertDatabaseHas('module_actions', [
            'client_service_id' => $service->id,
            'action' => 'suspend',
            'status' => 'failed',
            'source' => 'billing-automation',
            'last_error' => 'Provisioning returned false',
        ]);
    }

    private function createOverdueServiceInvoice(): array
    {
        $user = User::factory()->create();
        $product = Product::create([
            'name' => 'Starter Hosting',
            'type' => 'hosting',
            'description' => 'Starter plan',
        ]);

        $service = ClientService::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'domain' => 'example.test',
            'status' => 'active',
            'billing_cycle' => 'monthly',
            'recurring_amount' => 10,
            'next_due_date' => now()->addMonth()->toDateString(),
        ]);

        $invoice = Invoice::create([
            'user_id' => $user->id,
            'status' => 'unpaid',
            'subtotal' => 10,
            'tax' => 0,
            'total' => 10,
            'currency' => 'USD',
            'due_date' => now()->subDays(4)->toDateString(),
        ]);

        InvoiceItem::create([
            'invoice_id' => $invoice->id,
            'description' => 'Starter Hosting',
            'amount' => 10,
            'tax' => 0,
            'related_service_id' => $service->id,
        ]);

        return [$invoice, $service];
    }
}
