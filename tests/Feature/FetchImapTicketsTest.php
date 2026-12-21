<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\TicketReply;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FetchImapTicketsTest extends TestCase
{
    use RefreshDatabase;

    public function test_imap_polling_creates_ticket_and_initial_reply(): void
    {
        $user = User::factory()->create([
            'email' => 'client@example.com',
        ]);

        $emailFile = $this->writeRawEmailFixture(<<<'EMAIL'
From: Client Name <client@example.com>
Subject: IMAP Login problem

I cannot access via IMAP.
EMAIL);

        $this->artisan('support:fetch-imap-tickets', ['--file' => $emailFile])
            ->expectsOutput('Successfully processed inbound email.')
            ->assertExitCode(0);

        $ticket = Ticket::firstOrFail();

        $this->assertSame($user->id, $ticket->user_id);
        $this->assertSame('support', $ticket->department);
        $this->assertSame('IMAP Login problem', $ticket->subject);
        $this->assertSame('open', $ticket->status);

        $this->assertDatabaseHas(TicketReply::class, [
            'ticket_id' => $ticket->id,
            'user_id' => $user->id,
            'message' => 'I cannot access via IMAP.',
        ]);
    }

    public function test_imap_polling_appends_reply_using_ticket_number_format(): void
    {
        $user = User::factory()->create([
            'email' => 'client@example.com',
        ]);

        $ticket = Ticket::create([
            'user_id' => $user->id,
            'department' => 'support',
            'subject' => 'IMAP Login problem',
            'status' => 'closed',
            'priority' => 'medium',
        ]);

        $emailFile = $this->writeRawEmailFixture(<<<EMAIL
From: Client Name <client@example.com>
Subject: Re: [Ticket #{$ticket->id}] IMAP Login problem

Still broken.
EMAIL);

        $this->artisan('support:fetch-imap-tickets', ['--file' => $emailFile])
            ->expectsOutput('Successfully processed inbound email.')
            ->assertExitCode(0);

        $this->assertDatabaseCount('tickets', 1);
        $this->assertDatabaseHas(Ticket::class, [
            'id' => $ticket->id,
            'status' => 'open',
        ]);
        $this->assertDatabaseHas(TicketReply::class, [
            'ticket_id' => $ticket->id,
            'user_id' => $user->id,
            'message' => 'Still broken.',
        ]);
    }

    public function test_imap_polling_appends_reply_using_ticket_id_format(): void
    {
        $user = User::factory()->create([
            'email' => 'client@example.com',
        ]);

        $ticket = Ticket::create([
            'user_id' => $user->id,
            'department' => 'support',
            'subject' => 'IMAP Login problem',
            'status' => 'closed',
            'priority' => 'medium',
        ]);

        $emailFile = $this->writeRawEmailFixture(<<<EMAIL
From: Client Name <client@example.com>
Subject: Re: [Ticket ID: {$ticket->id}] IMAP Login problem

Still broken again.
EMAIL);

        $this->artisan('support:fetch-imap-tickets', ['--file' => $emailFile])
            ->expectsOutput('Successfully processed inbound email.')
            ->assertExitCode(0);

        $this->assertDatabaseCount('tickets', 1);
        $this->assertDatabaseHas(Ticket::class, [
            'id' => $ticket->id,
            'status' => 'open',
        ]);
        $this->assertDatabaseHas(TicketReply::class, [
            'ticket_id' => $ticket->id,
            'user_id' => $user->id,
            'message' => 'Still broken again.',
        ]);
    }

    public function test_imap_polling_fails_for_unknown_sender(): void
    {
        $emailFile = $this->writeRawEmailFixture(<<<'EMAIL'
From: Unknown <unknown@example.com>
Subject: Whoops

Not registered.
EMAIL);

        $this->artisan('support:fetch-imap-tickets', ['--file' => $emailFile])
            ->expectsOutput('Failed to process inbound email.')
            ->assertExitCode(1);

        $this->assertDatabaseCount('tickets', 0);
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
