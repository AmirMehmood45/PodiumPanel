<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\TicketReply;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PipeEmailCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_piped_email_creates_ticket_and_initial_reply(): void
    {
        $user = User::factory()->create([
            'email' => 'client@example.com',
        ]);

        $emailFile = $this->writeRawEmailFixture(<<<'EMAIL'
From: Client Name <client@example.com>
Subject: Login problem

I cannot access my hosting panel.
EMAIL);

        $this->artisan('tickets:pipe', ['--file' => $emailFile])
            ->expectsOutputToContain('Created new Ticket #')
            ->assertExitCode(0);

        $ticket = Ticket::firstOrFail();

        $this->assertSame($user->id, $ticket->user_id);
        $this->assertSame('support', $ticket->department);
        $this->assertSame('Login problem', $ticket->subject);
        $this->assertSame('open', $ticket->status);
        $this->assertSame('medium', $ticket->priority);

        $this->assertDatabaseHas(TicketReply::class, [
            'ticket_id' => $ticket->id,
            'user_id' => $user->id,
            'message' => 'I cannot access my hosting panel.',
        ]);
    }

    public function test_piped_reply_appends_to_owned_existing_ticket(): void
    {
        $user = User::factory()->create([
            'email' => 'client@example.com',
        ]);

        $ticket = Ticket::create([
            'user_id' => $user->id,
            'department' => 'support',
            'subject' => 'Login problem',
            'status' => 'closed',
            'priority' => 'medium',
        ]);

        $emailFile = $this->writeRawEmailFixture(<<<EMAIL
From: Client Name <client@example.com>
Subject: Re: [Ticket ID: {$ticket->id}] Login problem

This is still happening.
EMAIL);

        $this->artisan('tickets:pipe', ['--file' => $emailFile])
            ->expectsOutput("Appended reply to Ticket #{$ticket->id}")
            ->assertExitCode(0);

        $this->assertDatabaseCount('tickets', 1);
        $this->assertDatabaseHas(Ticket::class, [
            'id' => $ticket->id,
            'status' => 'open',
        ]);
        $this->assertDatabaseHas(TicketReply::class, [
            'ticket_id' => $ticket->id,
            'user_id' => $user->id,
            'message' => 'This is still happening.',
        ]);
    }

    private function writeRawEmailFixture(string $rawEmail): string
    {
        $path = tempnam(sys_get_temp_dir(), 'ticket-email-');

        file_put_contents($path, $rawEmail);

        $this->beforeApplicationDestroyed(function () use ($path): void {
            if (is_file($path)) {
                unlink($path);
            }
        });

        return $path;
    }
}
