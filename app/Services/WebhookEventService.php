<?php

namespace App\Services;

use App\Jobs\DispatchWebhookDelivery;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Ticket;
use App\Models\TicketReply;
use App\Models\WebhookDelivery;
use App\Models\WebhookSubscription;
use Illuminate\Support\Str;

class WebhookEventService
{
    public const INVOICE_PAID = 'invoice.paid';
    public const ORDER_APPROVED = 'order.approved';
    public const ORDER_CANCELLED = 'order.cancelled';
    public const TICKET_CREATED = 'ticket.created';
    public const TICKET_REPLIED = 'ticket.replied';

    public static function availableEvents(): array
    {
        return [
            self::INVOICE_PAID,
            self::ORDER_APPROVED,
            self::ORDER_CANCELLED,
            self::TICKET_CREATED,
            self::TICKET_REPLIED,
        ];
    }

    public function publish(string $event, array $data): void
    {
        $subscriptions = WebhookSubscription::query()
            ->where('is_active', true)
            ->get()
            ->filter(fn (WebhookSubscription $subscription): bool => $subscription->listensTo($event));

        foreach ($subscriptions as $subscription) {
            $this->publishToSubscription($subscription, $event, $data);
        }
    }

    public function publishToSubscription(WebhookSubscription $subscription, string $event, array $data): WebhookDelivery
    {
        $eventId = (string) Str::uuid();
        $delivery = WebhookDelivery::create([
            'webhook_subscription_id' => $subscription->id,
            'event_id' => $eventId,
            'event' => $event,
            'status' => WebhookDelivery::STATUS_PENDING,
            'payload' => [
                'id' => $eventId,
                'event' => $event,
                'created_at' => now()->toIso8601String(),
                'data' => $data,
            ],
        ]);

        DispatchWebhookDelivery::dispatch($delivery->id);

        return $delivery;
    }

    public function publishInvoicePaid(Invoice $invoice): void
    {
        $invoice->loadMissing(['user:id,name,email', 'items', 'transactions']);

        $this->publish(self::INVOICE_PAID, [
            'invoice' => $invoice->only([
                'id',
                'invoice_number',
                'user_id',
                'status',
                'subtotal',
                'tax',
                'total',
                'currency',
                'due_date',
                'paid_at',
            ]),
            'client' => $invoice->user?->only(['id', 'name', 'email']),
        ]);
    }

    public function publishOrderApproved(Order $order): void
    {
        $this->publishOrder(self::ORDER_APPROVED, $order);
    }

    public function publishOrderCancelled(Order $order): void
    {
        $this->publishOrder(self::ORDER_CANCELLED, $order);
    }

    public function publishTicketCreated(Ticket $ticket, ?TicketReply $reply = null): void
    {
        $this->publishTicket(self::TICKET_CREATED, $ticket, $reply);
    }

    public function publishTicketReplied(Ticket $ticket, TicketReply $reply): void
    {
        $this->publishTicket(self::TICKET_REPLIED, $ticket, $reply);
    }

    private function publishOrder(string $event, Order $order): void
    {
        $order->loadMissing(['user:id,name,email', 'product:id,name,type', 'invoice:id,invoice_number,status,total,currency', 'service:id,domain,status']);

        $this->publish($event, [
            'order' => $order->only([
                'id',
                'order_number',
                'user_id',
                'product_id',
                'client_service_id',
                'invoice_id',
                'status',
                'total_amount',
                'billing_cycle',
                'domain',
                'reviewed_at',
                'reviewed_by_id',
            ]),
            'client' => $order->user?->only(['id', 'name', 'email']),
            'product' => $order->product?->only(['id', 'name', 'type']),
            'invoice' => $order->invoice?->only(['id', 'invoice_number', 'status', 'total', 'currency']),
            'service' => $order->service?->only(['id', 'domain', 'status']),
        ]);
    }

    private function publishTicket(string $event, Ticket $ticket, ?TicketReply $reply): void
    {
        $ticket->loadMissing(['user:id,name,email']);

        $this->publish($event, [
            'ticket' => $ticket->only([
                'id',
                'user_id',
                'department',
                'subject',
                'status',
                'priority',
                'assigned_to',
                'sla_status',
            ]),
            'client' => $ticket->user?->only(['id', 'name', 'email']),
            'reply' => $reply?->only(['id', 'ticket_id', 'user_id', 'message', 'created_at']),
        ]);
    }
}
