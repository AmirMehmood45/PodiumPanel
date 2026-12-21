<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use App\Models\Ticket;
use App\Models\TicketReply;
use Illuminate\Support\Facades\DB;

class PipeEmailCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tickets:pipe {--file= : Read raw email from a file instead of standard input}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Pipe incoming email from stdin to the ticket system.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $rawEmail = $this->readRawEmail();

        if ($rawEmail === false || $rawEmail === '') {
            $this->error('No email content provided.');
            return Command::FAILURE;
        }

        // Parse the email using a basic regex/string parsing approach
        // For production, a robust package like Webklex/php-imap or similar MIME parser is recommended
        $parsed = $this->parseEmail($rawEmail);

        if (!$parsed['email'] || !$parsed['subject']) {
            $this->error('Could not parse email or subject.');
            return Command::FAILURE;
        }

        // Find the user associated with this email
        $user = User::where('email', $parsed['email'])->first();

        if (!$user) {
            // Optional: Create a guest user or reject the email
            $this->error("No registered user found with email: {$parsed['email']}");
            return Command::FAILURE;
        }

        // Check if the subject matches an existing ticket format, e.g., [Ticket ID: 1234]
        preg_match('/\[Ticket ID: (\d+)\]/i', $parsed['subject'], $matches);

        if (isset($matches[1])) {
            $ticketId = $matches[1];
            $ticket = Ticket::find($ticketId);

            if ($ticket && $ticket->user_id === $user->id) {
                // Append as a reply
                TicketReply::create([
                    'ticket_id' => $ticket->id,
                    'user_id' => $user->id,
                    'message' => $parsed['body'],
                ]);

                $ticket->update(['status' => 'open']); // Reopen if closed
                $this->info("Appended reply to Ticket #{$ticket->id}");
                return Command::SUCCESS;
            }
        }

        // Create a new ticket if no match
        $ticket = DB::transaction(function () use ($user, $parsed) {
            $ticket = Ticket::create([
                'user_id' => $user->id,
                'department' => 'support',
                'subject' => $parsed['subject'],
                'status' => 'open',
                'priority' => 'medium',
            ]);

            TicketReply::create([
                'ticket_id' => $ticket->id,
                'user_id' => $user->id,
                'message' => $parsed['body'],
            ]);

            return $ticket;
        });

        $this->info("Created new Ticket #{$ticket->id}");
        return Command::SUCCESS;
    }

    private function readRawEmail(): string|false
    {
        $file = $this->option('file');

        if ($file) {
            if (!is_readable($file)) {
                return false;
            }

            return file_get_contents($file);
        }

        // Read the raw email from standard input (piped from cPanel/Postfix)
        return file_get_contents('php://stdin');
    }

    /**
     * Basic parsing of raw MIME email.
     */
    protected function parseEmail($rawEmail)
    {
        $lines = explode("\n", str_replace("\r\n", "\n", $rawEmail));

        $headers = [];
        $body = '';
        $isBody = false;

        foreach ($lines as $line) {
            if ($line === '' && !$isBody) {
                $isBody = true;
                continue;
            }

            if (!$isBody) {
                if (preg_match('/^([a-zA-Z\-]+):\s*(.+)$/i', $line, $matches)) {
                    $headers[strtolower($matches[1])] = $matches[2];
                }
            } else {
                $body .= $line . "\n";
            }
        }

        // Extract clean email address from "From: Name <email@example.com>"
        $from = $headers['from'] ?? '';
        preg_match('/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/', $from, $emailMatches);
        $cleanEmail = $emailMatches[0] ?? null;

        // Clean subject
        $subject = $headers['subject'] ?? 'No Subject';

        return [
            'email' => $cleanEmail,
            'subject' => $subject,
            'body' => trim($body),
        ];
    }
}
