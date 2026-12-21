<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SupportTicketWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_ticket_creation_sets_controlled_department_and_sla_targets(): void
    {
        $now = Carbon::parse('2026-07-04 09:00:00');
        $this->travelTo($now);

        $client = User::factory()->create();

        $this->actingAs($client)
            ->post(route('client.tickets.store'), [
                'department' => 'billing',
                'priority' => 'high',
                'subject' => 'Invoice dispute',
                'message' => 'Please review this invoice.',
            ])
            ->assertRedirect();

        $ticket = Ticket::firstOrFail();

        $this->assertSame($client->id, $ticket->user_id);
        $this->assertSame('billing', $ticket->department);
        $this->assertSame('high', $ticket->priority);
        $this->assertSame('pending', $ticket->sla_status);
        $this->assertTrue($ticket->first_response_due_at->equalTo($now->copy()->addHours(4)));
        $this->assertTrue($ticket->resolution_due_at->equalTo($now->copy()->addHours(24)));
    }

    public function test_staff_can_assign_department_and_priority_workflow(): void
    {
        $admin = $this->staffUser('super-admin', ['name' => 'Morgan Admin']);
        $support = $this->staffUser('support-staff', ['name' => 'Riley Support']);
        $client = User::factory()->create();
        $ticket = $this->ticketFor($client, ['department' => 'support', 'priority' => 'medium']);

        $this->actingAs($admin)
            ->from(route('admin.tickets.show', $ticket))
            ->patch(route('admin.tickets.workflow.update', $ticket), [
                'department' => 'technical',
                'priority' => 'low',
                'assigned_to' => $support->id,
            ])
            ->assertRedirect(route('admin.tickets.show', $ticket))
            ->assertSessionHas('status', 'Ticket workflow updated.');

        $ticket->refresh();

        $this->assertSame('technical', $ticket->department);
        $this->assertSame('low', $ticket->priority);
        $this->assertSame($support->id, $ticket->assigned_to);

        $this->actingAs($admin)
            ->get(route('admin.tickets.show', $ticket))
            ->assertOk()
            ->assertSee('Technical Support')
            ->assertSee('Riley Support');
    }

    public function test_staff_reply_marks_first_response_and_sla_met(): void
    {
        Mail::fake();

        $now = Carbon::parse('2026-07-04 10:00:00');
        $this->travelTo($now);

        $admin = $this->staffUser('super-admin');
        $client = User::factory()->create();
        $ticket = $this->ticketFor($client, [
            'first_response_due_at' => $now->copy()->addHour(),
            'resolution_due_at' => $now->copy()->addDay(),
        ]);

        $this->actingAs($admin)
            ->from(route('admin.tickets.show', $ticket))
            ->post(route('admin.tickets.reply', $ticket), [
                'message' => 'We are checking this now.',
                'status' => 'answered',
            ])
            ->assertRedirect(route('admin.tickets.show', $ticket));

        $ticket->refresh();

        $this->assertSame('answered', $ticket->status);
        $this->assertTrue($ticket->first_responded_at->equalTo($now));
        $this->assertSame('met', $ticket->sla_status);
    }

    public function test_breached_tickets_can_be_filtered_and_escalated(): void
    {
        $admin = $this->staffUser('super-admin');
        $support = $this->staffUser('support-staff', ['name' => 'Escalation Owner']);
        $client = User::factory()->create();
        $ticket = $this->ticketFor($client, [
            'subject' => 'Production outage',
            'first_response_due_at' => now()->subHour(),
            'resolution_due_at' => now()->addHours(2),
            'sla_status' => 'pending',
        ]);
        $ticket->forceFill(['sla_status' => 'pending'])->save();

        $this->actingAs($admin)
            ->get(route('admin.tickets.index', ['sla' => 'breached']))
            ->assertOk()
            ->assertSee('Production outage')
            ->assertSee('Breached');

        $this->actingAs($admin)
            ->from(route('admin.tickets.show', $ticket))
            ->post(route('admin.tickets.escalate', $ticket), [
                'assigned_to' => $support->id,
                'escalation_reason' => 'First response SLA was missed.',
            ])
            ->assertRedirect(route('admin.tickets.show', $ticket))
            ->assertSessionHas('status', 'Ticket escalated for senior support review.');

        $ticket->refresh();

        $this->assertSame($support->id, $ticket->assigned_to);
        $this->assertNotNull($ticket->escalated_at);
        $this->assertSame('First response SLA was missed.', $ticket->escalation_reason);
        $this->assertSame('breached', $ticket->sla_status);
    }

    public function test_admin_queue_exposes_commercial_support_workflow_controls(): void
    {
        $admin = $this->staffUser('super-admin');
        $support = $this->staffUser('support-staff', ['name' => 'Queue Owner']);
        $client = User::factory()->create();

        $breachedTicket = $this->ticketFor($client, [
            'subject' => 'Escalated production incident',
            'department' => 'technical',
            'priority' => 'high',
            'assigned_to' => $support->id,
            'first_response_due_at' => now()->subHour(),
            'resolution_due_at' => now()->addHours(2),
            'sla_status' => 'pending',
        ]);
        $breachedTicket->forceFill(['sla_status' => 'pending'])->save();

        $this->ticketFor($client, [
            'subject' => 'Routine billing question',
            'department' => 'billing',
            'priority' => 'medium',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.tickets.index', [
                'assigned_to' => $support->id,
                'sla' => 'breached',
            ]))
            ->assertOk()
            ->assertSee('ticket-assigned-filter', false)
            ->assertSee('ticket-sla-filter', false)
            ->assertSee('Queue Owner')
            ->assertSee('Escalated production incident')
            ->assertSee('Breached')
            ->assertDontSee('Routine billing question');

        $this->actingAs($admin)
            ->get(route('admin.tickets.show', $breachedTicket))
            ->assertOk()
            ->assertSee(route('admin.tickets.workflow.update', $breachedTicket), false)
            ->assertSee(route('admin.tickets.escalate', $breachedTicket), false)
            ->assertSee('ticket-workflow-department', false)
            ->assertSee('ticket-workflow-priority', false)
            ->assertSee('ticket-workflow-assigned-to', false)
            ->assertSee('ticket-escalation-reason', false);
    }

    private function staffUser(string $roleName, array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
        $user->assignRole($roleName);

        return $user;
    }

    private function ticketFor(User $client, array $attributes = []): Ticket
    {
        $ticket = new Ticket(array_merge([
            'user_id' => $client->id,
            'department' => 'support',
            'subject' => 'Need help',
            'status' => 'open',
            'priority' => 'medium',
        ], $attributes));

        if (! isset($attributes['first_response_due_at']) || ! isset($attributes['resolution_due_at'])) {
            $ticket->applySlaTargets(now());
        } else {
            $ticket->refreshSlaStatus();
        }

        $ticket->save();

        return $ticket;
    }
}
