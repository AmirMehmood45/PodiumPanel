<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProductionRoutePlaceholderTest extends TestCase
{
    use RefreshDatabase;

    public function test_unsupported_placeholder_web_routes_are_not_published(): void
    {
        foreach ([
            'admin.clients.create',
            'admin.clients.store',
            'admin.clients.edit',
            'admin.clients.update',
            'admin.clients.destroy',
            'admin.products.show',
            'admin.servers.show',
            'admin.tickets.create',
            'admin.tickets.store',
            'admin.tickets.edit',
            'admin.tickets.update',
            'admin.tickets.destroy',
            'admin.knowledgebase.show',
            'client.domains.create',
            'client.domains.edit',
            'client.domains.update',
            'client.domains.destroy',
        ] as $routeName) {
            $this->assertFalse(Route::has($routeName), "Route [{$routeName}] should not be published.");
        }
    }

    public function test_unsupported_service_upgrade_api_route_is_not_published(): void
    {
        $hasUpgradeRoute = collect(Route::getRoutes())->contains(function ($route): bool {
            return in_array('POST', $route->methods(), true)
                && $route->uri() === 'api/client/services/{id}/upgrade';
        });

        $this->assertFalse($hasUpgradeRoute);
    }

    public function test_client_invoice_download_returns_pdf_for_owner(): void
    {
        $client = User::factory()->create();
        $invoice = Invoice::create([
            'user_id' => $client->id,
            'status' => 'unpaid',
            'subtotal' => 25,
            'tax' => 0,
            'total' => 25,
            'currency' => 'USD',
            'due_date' => now()->addWeek()->toDateString(),
        ]);

        $this->actingAs($client)
            ->get(route('client.invoices.download', $invoice))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_admin_ticket_status_route_is_published_and_updates_ticket(): void
    {
        $admin = User::factory()->create();
        Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $admin->assignRole('super-admin');

        $ticket = Ticket::create([
            'user_id' => User::factory()->create()->id,
            'department' => 'support',
            'subject' => 'Need help',
            'status' => 'open',
            'priority' => 'medium',
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.tickets.updateStatus', $ticket), ['status' => 'closed'])
            ->assertRedirect()
            ->assertSessionHas('status', 'Ticket status updated.');

        $this->assertSame('closed', $ticket->fresh()->status);
    }
}
