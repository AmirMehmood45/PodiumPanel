<?php

namespace App\Services;

use App\Models\User;
use App\Models\Ticket;
use App\Models\TicketReply;
use Illuminate\Support\Facades\DB;

class InboundEmailTicketIngestionService
{
    public function ingest(string $rawEmail): bool
    {
        if (empty($rawEmail)) {
            return false;
        }

        $parsed = $this->parseEmail($rawEmail);

        if (!$parsed['email'] || !$parsed['subject']) {
            return false;
        }

        $user = User::where('email', $parsed['email'])->first();

        if (!$user) {
            return false;
        }

        // Check for existing ticket ID in subject
        // Supports [Ticket ID: 123] and [Ticket #123] based on requirements
        if (preg_match('/\[Ticket (?:ID:\s*|#)(\d+)\]/i', $parsed['subject'], $matches)) {
            $ticketId = $matches[1];
            $ticket = Ticket::find($ticketId);

            if ($ticket && $ticket->user_id === $user->id) {
                TicketReply::create([
                    'ticket_id' => $ticket->id,
                    'user_id' => $user->id,
                    'message' => $parsed['body'],
                ]);

                $ticket->update(['status' => 'open']);
                return true;
            }
        }

        DB::transaction(function () use ($user, $parsed) {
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
        });

        return true;
    }

    protected function parseEmail(string $rawEmail): array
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

        $from = $headers['from'] ?? '';
        preg_match('/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/', $from, $emailMatches);
        $cleanEmail = $emailMatches[0] ?? null;

        $subject = $headers['subject'] ?? 'No Subject';

        return [
            'email' => $cleanEmail,
            'subject' => $subject,
            'body' => trim($body),
        ];
    }
}
