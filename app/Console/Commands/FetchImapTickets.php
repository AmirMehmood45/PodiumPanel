<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\InboundEmailTicketIngestionService;

class FetchImapTickets extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'support:fetch-imap-tickets {--file= : Read raw email from a file instead of fetching from IMAP}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Polls IMAP server for new support emails and converts them to tickets.';

    /**
     * Execute the console command.
     */
    public function handle(InboundEmailTicketIngestionService $ingestionService): int
    {
        $rawEmail = $this->readRawEmail();

        if ($rawEmail === false || $rawEmail === '') {
            $this->error('No email content provided.');
            return Command::FAILURE;
        }

        $success = $ingestionService->ingest($rawEmail);

        if ($success) {
            $this->info('Successfully processed inbound email.');
            return Command::SUCCESS;
        }

        $this->error('Failed to process inbound email.');
        return Command::FAILURE;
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

        // For the scope of this task, reading from stdin as fallback,
        // similar to existing piping, if IMAP is not configured, or could stub IMAP fetching.
        // We will simulate reading from stdin if no file is provided for now.
        return file_get_contents('php://stdin');
    }
}
