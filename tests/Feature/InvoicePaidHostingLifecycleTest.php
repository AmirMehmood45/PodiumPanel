<?php

namespace Tests\Feature;

use App\Events\InvoicePaid;
use App\Listeners\ProvisionHostingAccount;
use App\Models\ClientService;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Product;
use App\Models\Server;
use App\Models\User;
use App\Services\ProvisioningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Mockery;
use Tests\TestCase;

class InvoicePaidHostingLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_paid_invoice_restores_suspended_hosting_service_without_missing_whm_method(): void
    {
        [$invoice, $service] = $this->createPaidInvoiceForSuspendedHostingService();

        app(ProvisionHostingAccount::class)->handle(new InvoicePaid($invoice->fresh(['items.service'])));

        $this->assertSame('active', $service->fresh()->status);
    }

    public function test_paid_invoice_keeps_suspended_hosting_service_suspended_when_whm_unsuspend_fails(): void
    {
        [$invoice, $service] = $this->createPaidInvoiceForSuspendedHostingService();
        $originalDueDate = $service->next_due_date;

        $provisioning = Mockery::mock(ProvisioningService::class);
        $provisioning->shouldReceive('unsuspendAccount')
            ->once()
            ->with(Mockery::on(fn (ClientService $value): bool => $value->is($service)))
            ->andReturnFalse();
        $this->app->instance(ProvisioningService::class, $provisioning);

        app(ProvisionHostingAccount::class)->handle(new InvoicePaid($invoice->fresh(['items.service'])));

        $service->refresh();

        $this->assertSame('suspended', $service->status);
        $this->assertSame($originalDueDate, $service->next_due_date);
        $this->assertDatabaseHas('module_actions', [
            'client_service_id' => $service->id,
            'action' => 'unsuspend',
            'status' => 'failed',
            'source' => 'invoice-paid-listener',
            'last_error' => 'Provisioning service returned false',
        ]);
    }

    private function createPaidInvoiceForSuspendedHostingService(): array
    {
        $user = User::factory()->create();
        $product = Product::create([
            'name' => 'Restorable Hosting',
            'type' => 'hosting',
            'description' => 'Hosting plan',
            'pricing_type' => 'recurring',
            'auto_setup' => 'payment',
            'is_active' => true,
        ]);
        $server = Server::create([
            'name' => 'Mock WHM',
            'hostname' => 'mockhost.local',
            'ip_address' => '192.0.2.10',
            'type' => 'cpanel',
            'username' => 'root',
            'api_token' => Crypt::encryptString('mock-token'),
            'max_accounts' => 100,
            'active_accounts' => 1,
            'status' => 'active',
        ]);
        $service = ClientService::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'server_id' => $server->id,
            'domain' => 'restore-paid.test',
            'username' => 'restore1',
            'status' => 'suspended',
            'billing_cycle' => 'monthly',
            'recurring_amount' => 10,
            'next_due_date' => now()->toDateString(),
        ]);
        $invoice = Invoice::create([
            'user_id' => $user->id,
            'status' => 'paid',
            'subtotal' => 10,
            'tax' => 0,
            'total' => 10,
            'currency' => 'USD',
            'due_date' => now()->toDateString(),
            'paid_at' => now(),
        ]);
        InvoiceItem::create([
            'invoice_id' => $invoice->id,
            'description' => 'Restorable Hosting',
            'amount' => 10,
            'tax' => 0,
            'related_service_id' => $service->id,
        ]);

        return [$invoice, $service];
    }
}
