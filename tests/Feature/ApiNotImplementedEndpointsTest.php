<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Ticket;
use App\Models\TicketReply;
use App\Models\User;
use Database\Seeders\InitialDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiNotImplementedEndpointsTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_login_issues_sanctum_token_and_rejects_bad_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'client@example.test',
            'password' => 'secret-password',
        ]);

        $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'secret-password',
            'device_name' => 'integration-test',
        ])
            ->assertOk()
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('user.email', 'client@example.test')
            ->assertJsonStructure(['token']);

        $this->assertDatabaseHas('personal_access_tokens', [
            'name' => 'integration-test',
            'tokenable_id' => $user->id,
        ]);

        $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_admin_api_can_create_invoice_with_items(): void
    {
        $admin = $this->actingAsSeededAdmin();
        $client = User::factory()->create();

        $this->postJson('/api/admin/invoices', [
            'user_id' => $client->id,
            'currency' => 'usd',
            'due_date' => now()->addWeek()->toDateString(),
            'items' => [
                [
                    'description' => 'Managed hosting',
                    'amount' => 25.00,
                    'tax' => 2.50,
                ],
                [
                    'description' => 'Migration support',
                    'amount' => 10.00,
                ],
            ],
        ])
            ->assertCreated()
            ->assertJsonPath('message', 'Invoice created successfully.')
            ->assertJsonPath('invoice.user_id', $client->id)
            ->assertJsonCount(2, 'invoice.items');

        $invoice = Invoice::query()->where('user_id', $client->id)->firstOrFail();

        $this->assertSame('unpaid', $invoice->status);
        $this->assertSame('37.50', $invoice->total);
        $this->assertDatabaseHas('invoice_items', [
            'invoice_id' => $invoice->id,
            'description' => 'Managed hosting',
            'amount' => 25.00,
            'tax' => 2.50,
        ]);
        $this->assertAuthenticatedAs($admin);
    }

    public function test_admin_api_can_refund_paid_invoice(): void
    {
        $this->actingAsSeededAdmin();
        $client = User::factory()->create();
        $invoice = $this->createPaidInvoice($client, 42.25);

        $this->postJson("/api/admin/invoices/{$invoice->id}/refund", [
            'reason' => 'Duplicate payment',
        ])
            ->assertOk()
            ->assertJsonPath('message', 'Invoice refunded successfully.')
            ->assertJsonPath('invoice.status', 'refunded');

        $this->assertSame('refunded', $invoice->fresh()->status);
        $this->assertDatabaseHas('transactions', [
            'invoice_id' => $invoice->id,
            'gateway' => 'manual_refund',
            'amount' => -42.25,
            'status' => 'success',
        ]);
    }

    public function test_admin_api_can_generate_ticket_summary_and_ai_draft(): void
    {
        $this->actingAsSeededAdmin();
        $client = User::factory()->create(['name' => 'Taylor Client']);
        $ticket = Ticket::create([
            'user_id' => $client->id,
            'subject' => 'Cannot access cPanel',
            'status' => 'open',
            'priority' => 'high',
            'department' => 'technical',
        ]);

        TicketReply::create([
            'ticket_id' => $ticket->id,
            'user_id' => $client->id,
            'message' => 'The cPanel login keeps failing after password reset.',
        ]);

        $this->postJson("/api/admin/tickets/{$ticket->id}/summarize")
            ->assertOk()
            ->assertJsonPath('message', 'Ticket summary generated successfully.')
            ->assertJsonPath('ticket.ai_summary', "Mock AI Summary: The client is experiencing an issue regarding 'Cannot access cPanel'. Awaiting admin review.");

        $this->postJson("/api/admin/tickets/{$ticket->id}/ai-draft")
            ->assertOk()
            ->assertJsonPath('message', 'Ticket reply draft generated successfully.')
            ->assertJsonPath('draft', "Hello Taylor Client,\n\nThank you for reaching out regarding 'Cannot access cPanel'. We are currently looking into this issue and will update you shortly.\n\nBest regards,\nSupport Team");
    }

    private function actingAsSeededAdmin(): User
    {
        $this->seed(InitialDataSeeder::class);

        $admin = User::where('email', 'admin@example.test')->firstOrFail();

        Sanctum::actingAs($admin);

        return $admin;
    }

    private function createPaidInvoice(User $user, float $total): Invoice
    {
        return Invoice::create([
            'user_id' => $user->id,
            'status' => 'paid',
            'subtotal' => $total,
            'tax' => 0,
            'total' => $total,
            'currency' => 'USD',
            'due_date' => now()->toDateString(),
            'paid_at' => now(),
        ]);
    }
}
