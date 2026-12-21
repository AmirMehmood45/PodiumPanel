<?php

namespace App\Services;

use App\Mail\TemplatedEmail;
use App\Models\ClientService;
use App\Models\Domain;
use App\Models\EmailTemplate;
use App\Models\Invoice;
use App\Models\Ticket;
use App\Models\TicketReply;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Arr;

class NotificationService
{
    public function sendInvoiceGenerated(Invoice $invoice): bool
    {
        $invoice->loadMissing(['user', 'items']);

        if (!$invoice->user) {
            return false;
        }

        return $this->sendTemplate($invoice->user, 'invoice_generated', [
            'client' => $this->clientContext($invoice->user),
            'invoice' => [
                'id' => $invoice->id,
                'number' => $invoice->invoice_number,
                'total' => number_format((float) $invoice->total, 2),
                'currency' => $invoice->currency,
                'due_date' => optional($invoice->due_date ? \Illuminate\Support\Carbon::parse($invoice->due_date) : null)->format('M d, Y'),
            ],
        ]);
    }

    public function sendDomainExpiryAlert(Domain $domain, int $days): bool
    {
        $domain->loadMissing('user');

        if (!$domain->user) {
            return false;
        }

        return $this->sendTemplate($domain->user, 'domain_expiry_alert', [
            'client' => $this->clientContext($domain->user),
            'domain' => [
                'name' => $domain->domain_name,
                'expiry_date' => optional($domain->expiry_date)->format('M d, Y'),
                'days' => $days,
            ],
        ]);
    }

    public function sendTicketReply(Ticket $ticket, TicketReply $reply): bool
    {
        $ticket->loadMissing('user');

        if (!$ticket->user) {
            return false;
        }

        return $this->sendTemplate($ticket->user, 'ticket_reply', [
            'client' => $this->clientContext($ticket->user),
            'ticket' => [
                'id' => $ticket->id,
                'subject' => $ticket->subject,
                'status' => $ticket->status,
            ],
            'reply' => [
                'message' => $reply->message,
            ],
        ]);
    }

    public function sendServiceSuspended(ClientService $service, ?Invoice $invoice = null): bool
    {
        $service->loadMissing(['product', 'user']);

        if (!$service->user) {
            return false;
        }

        return $this->sendTemplate($service->user, 'service_suspended', [
            'client' => $this->clientContext($service->user),
            'service' => [
                'id' => $service->id,
                'product' => $service->product?->name ?? 'Service',
                'domain' => $service->domain ?? '',
                'status' => $service->status,
            ],
            'invoice' => [
                'id' => $invoice?->id ?? '',
                'number' => $invoice?->invoice_number ?? '',
            ],
        ]);
    }

    public function sendTemplate(User $recipient, string $templateName, array $context): bool
    {
        if (blank($recipient->email)) {
            return false;
        }

        $template = EmailTemplate::where('name', $templateName)->first();

        if (!$template) {
            Log::warning("Email template [$templateName] not found. Email not sent.");
            return false;
        }

        Mail::to($recipient->email)->queue(new TemplatedEmail(
            $this->renderTemplateText($template->subject, $context),
            $this->renderTemplateText($template->body, $context),
        ));

        return true;
    }

    public function renderTemplateText(string $text, array $context): string
    {
        $values = Arr::dot($context);

        return preg_replace_callback('/{{\s*([A-Za-z0-9_.-]+)\s*}}/', function (array $matches) use ($values): string {
            $key = $matches[1];

            if (!array_key_exists($key, $values)) {
                return $matches[0];
            }

            return (string) $values[$key];
        }, $text);
    }

    public function sendWhatsApp($to, $message)
    {
        $twilioSid = config('services.twilio.sid');
        $twilioAuthToken = config('services.twilio.auth_token');
        $twilioWhatsAppNumber = config('services.twilio.whatsapp_number');

        if (!$twilioSid || !$twilioAuthToken || !$twilioWhatsAppNumber) {
            Log::warning('Twilio credentials not configured. WhatsApp notification not sent.');
            return false;
        }

        try {
            $response = Http::withBasicAuth($twilioSid, $twilioAuthToken)
                ->asForm()
                ->post("https://api.twilio.com/2010-04-01/Accounts/$twilioSid/Messages.json", [
                    'From' => "whatsapp:$twilioWhatsAppNumber",
                    'To' => "whatsapp:$to",
                    'Body' => $message,
                ]);

            if ($response->successful()) {
                Log::info("WhatsApp message sent to $to: $message");
                return true;
            } else {
                Log::error("Failed to send WhatsApp message to $to: " . $response->body());
                return false;
            }
        } catch (\Exception $e) {
            Log::error("Exception sending WhatsApp message to $to: " . $e->getMessage());
            return false;
        }
    }

    public function sendTelegram($chatId, $message)
    {
        $botToken = config('services.telegram.bot_token');

        if (!$botToken || !$chatId) {
            Log::warning('Telegram credentials not configured. Skipping notification.');
            return false;
        }

        try {
            $response = Http::post("https://api.telegram.org/bot$botToken/sendMessage", [
                'chat_id' => $chatId,
                'text' => $message,
                'parse_mode' => 'Markdown',
            ]);

            if ($response->successful()) {
                return true;
            }

            Log::error('Telegram API Error: ' . $response->body());
            return false;
        } catch (\Exception $e) {
            Log::error('Telegram Exception: ' . $e->getMessage());
            return false;
        }
    }

    private function clientContext(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
        ];
    }
}
