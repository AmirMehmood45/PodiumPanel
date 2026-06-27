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

class ProvisioningServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_invoice_payment_provisions_pending_service_via_adapter(): void
    {
        $user = User::factory()->create();
        $product = Product::create([
            'name' => 'Starter Hosting',
            'type' => 'hosting',
            'description' => 'Starter plan',
            'price' => 10,
            'billing_cycle' => 'monthly',
        ]);

        $service = ClientService::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'domain' => 'example.test',
            'status' => 'pending',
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
            'due_date' => now()->toDateString(),
        ]);

        InvoiceItem::create([
            'invoice_id' => $invoice->id,
            'description' => 'Starter Hosting',
            'amount' => 10,
            'tax' => 0,
            'related_service_id' => $service->id,
        ]);

        $provisioning = Mockery::mock(ProvisioningService::class);
        $provisioning->shouldReceive('provisionAccount')
            ->once()
            ->with(Mockery::on(fn (ClientService $value) => $value->is($service)))
            ->andReturnTrue();

        $this->app->instance(ProvisioningService::class, $provisioning);

        $this->actingAs($user)
            ->post(route('client.invoices.pay', $invoice), ['gateway' => 'stripe'])
            ->assertRedirect();

        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertSame('active', $service->fresh()->status);
        $this->assertDatabaseHas('transactions', [
            'invoice_id' => $invoice->id,
            'gateway' => 'stripe',
            'amount' => 10,
            'status' => 'success',
        ]);
    }
}
