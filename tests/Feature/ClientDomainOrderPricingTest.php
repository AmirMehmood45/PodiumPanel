<?php

namespace Tests\Feature;

use App\Models\Domain;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\TldPricing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientDomainOrderPricingTest extends TestCase
{
    use RefreshDatabase;

    public function test_domain_order_uses_active_tld_register_and_renew_prices(): void
    {
        $user = User::factory()->create();

        TldPricing::create([
            'extension' => '.dev',
            'register_price' => 21.25,
            'renew_price' => 24.50,
            'transfer_price' => 18.00,
            'is_active' => true,
        ]);

        TldPricing::create([
            'extension' => '.test',
            'register_price' => 1.00,
            'renew_price' => 1.00,
            'transfer_price' => 1.00,
            'is_active' => false,
        ]);

        $response = $this->actingAs($user)->post(route('client.domains.store'), [
            'domain_name' => 'priced-domain.dev',
            'years' => 2,
        ]);

        $invoice = Invoice::query()->where('user_id', $user->id)->firstOrFail();
        $domain = Domain::query()->where('user_id', $user->id)->firstOrFail();
        $item = InvoiceItem::query()->where('invoice_id', $invoice->id)->firstOrFail();

        $response->assertRedirect(route('client.invoices.show', $invoice));

        $this->assertSame('priced-domain.dev', $domain->domain_name);
        $this->assertSame('pending', $domain->status);
        $this->assertEquals('24.50', $domain->recurring_amount);
        $this->assertEquals('42.50', $invoice->subtotal);
        $this->assertEquals('42.50', $invoice->total);
        $this->assertSame('Domain Registration - priced-domain.dev (2 Year/s)', $item->description);
        $this->assertEquals('42.50', $item->amount);
    }

    public function test_domain_order_falls_back_to_default_price_when_tld_is_missing(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('client.domains.store'), [
            'domain_name' => 'fallback-domain.invalid',
            'years' => 3,
        ]);

        $invoice = Invoice::query()->where('user_id', $user->id)->firstOrFail();
        $domain = Domain::query()->where('user_id', $user->id)->firstOrFail();
        $item = InvoiceItem::query()->where('invoice_id', $invoice->id)->firstOrFail();

        $response->assertRedirect(route('client.invoices.show', $invoice));

        $this->assertSame('fallback-domain.invalid', $domain->domain_name);
        $this->assertEquals('15.00', $domain->recurring_amount);
        $this->assertEquals('45.00', $invoice->subtotal);
        $this->assertEquals('45.00', $invoice->total);
        $this->assertEquals('45.00', $item->amount);
    }
}
