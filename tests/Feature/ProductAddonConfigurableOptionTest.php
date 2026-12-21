<?php

namespace Tests\Feature;

use App\Models\ClientService;
use App\Models\ConfigurableOptionGroup;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductAddon;
use App\Models\ProductPricing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProductAddonConfigurableOptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_manage_and_assign_product_addons_and_configurable_options(): void
    {
        $admin = $this->admin();
        $product = $this->recurringProduct();

        $this->actingAs($admin)
            ->post(route('admin.product-addons.store'), [
                'name' => 'Dedicated IP',
                'description' => 'Static IP address',
                'pricing_monthly' => 3,
                'pricing_annually' => 30,
                'setup_fee' => 2,
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Product addon created successfully.');

        $this->actingAs($admin)
            ->post(route('admin.configurable-option-groups.store'), [
                'name' => 'Server Resources',
                'description' => 'Resource selection',
                'options' => [
                    [
                        'name' => 'Memory',
                        'type' => 'dropdown',
                        'values' => [
                            [
                                'name' => '4 GB',
                                'pricing_monthly' => 4,
                                'pricing_annually' => 40,
                            ],
                        ],
                    ],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Configurable option group created successfully.');

        $addon = ProductAddon::sole();
        $group = ConfigurableOptionGroup::with('options.values')->sole();

        $this->actingAs($admin)
            ->put(route('admin.products.update', $product), [
                'name' => $product->name,
                'type' => $product->type,
                'whm_package' => null,
                'description' => $product->description,
                'pricing_type' => $product->pricing_type,
                'auto_setup' => $product->auto_setup,
                'is_active' => '1',
                'currency_code' => 'USD',
                'setup_fee' => 10,
                'monthly' => 20,
                'quarterly' => 60,
                'semi_annually' => 120,
                'annually' => 200,
                'biennially' => 400,
                'triennially' => 600,
                'product_addons' => [$addon->id],
                'configurable_option_groups' => [$group->id],
            ])
            ->assertRedirect(route('admin.products.index'));

        $product->refresh();

        $this->assertTrue($product->addons()->whereKey($addon->id)->exists());
        $this->assertTrue($product->configurableOptionGroups()->whereKey($group->id)->exists());

        $this->actingAs($admin)
            ->get(route('admin.products.edit', $product))
            ->assertOk()
            ->assertSee('Dedicated IP')
            ->assertSee('Server Resources');
    }

    public function test_client_order_prices_and_persists_selected_addons_and_configurable_options(): void
    {
        $client = User::factory()->create();
        $product = $this->recurringProduct();

        $addon = ProductAddon::create([
            'name' => 'Dedicated IP',
            'description' => 'Static IP',
            'pricing_monthly' => 3,
            'pricing_annually' => 30,
            'setup_fee' => 2,
        ]);
        $group = ConfigurableOptionGroup::create([
            'name' => 'Server Resources',
            'description' => 'Resource selection',
        ]);
        $option = $group->options()->create([
            'name' => 'Memory',
            'type' => 'dropdown',
            'order' => 0,
        ]);
        $value = $option->values()->create([
            'name' => '4 GB',
            'pricing_monthly' => 4,
            'pricing_annually' => 40,
            'order' => 0,
        ]);

        $product->addons()->attach($addon);
        $product->configurableOptionGroups()->attach($group);

        $this->actingAs($client)
            ->get(route('client.services.create'))
            ->assertOk()
            ->assertSee('Dedicated IP')
            ->assertSee('Memory')
            ->assertSee('4 GB');

        $response = $this->actingAs($client)->post(route('client.services.store'), [
            'product_id' => $product->id,
            'domain' => 'configured-order.test',
            'billing_cycle' => 'monthly',
            'addons' => [$addon->id],
            'configurable_options' => [
                $option->id => $value->id,
            ],
        ]);

        $invoice = Invoice::with('items')->sole();
        $service = ClientService::with(['addons', 'configurableOptions'])->sole();
        $order = Order::sole();

        $response->assertRedirect(route('client.invoices.show', $invoice));

        $this->assertEquals(39, $invoice->subtotal);
        $this->assertEquals(39, $invoice->total);
        $this->assertEquals(27, $service->recurring_amount);
        $this->assertSame(Order::STATUS_PENDING_PAYMENT, $order->status);
        $this->assertSame([$addon->id], $order->selected_addon_ids);
        $this->assertSame((string) $value->id, (string) $order->selected_configurable_options[$option->id]);

        $this->assertDatabaseHas('client_service_addons', [
            'client_service_id' => $service->id,
            'product_addon_id' => $addon->id,
            'recurring_amount' => 3,
            'billing_cycle' => 'monthly',
        ]);
        $this->assertDatabaseHas('client_service_options', [
            'client_service_id' => $service->id,
            'configurable_option_id' => $option->id,
            'configurable_option_value_id' => $value->id,
        ]);
        $this->assertDatabaseHas('invoice_items', [
            'invoice_id' => $invoice->id,
            'description' => 'Addon: Dedicated IP',
            'amount' => 3,
        ]);
        $this->assertDatabaseHas('invoice_items', [
            'invoice_id' => $invoice->id,
            'description' => 'Addon Setup: Dedicated IP',
            'amount' => 2,
        ]);
        $this->assertDatabaseHas('invoice_items', [
            'invoice_id' => $invoice->id,
            'description' => 'Configurable Option: Memory: 4 GB',
            'amount' => 4,
        ]);
    }

    private function recurringProduct(): Product
    {
        $product = Product::create([
            'name' => 'Configurable Hosting',
            'type' => 'hosting',
            'description' => 'Hosting with optional resources',
            'pricing_type' => 'recurring',
            'require_domain' => false,
            'auto_setup' => 'payment',
            'is_active' => true,
        ]);

        ProductPricing::create([
            'product_id' => $product->id,
            'currency_code' => 'USD',
            'setup_fee' => 10,
            'monthly' => 20,
            'quarterly' => 60,
            'semi_annually' => 120,
            'annually' => 200,
            'biennially' => 400,
            'triennially' => 600,
        ]);

        return $product;
    }

    private function admin(): User
    {
        $admin = User::factory()->create();
        Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $admin->assignRole('super-admin');

        return $admin;
    }
}
