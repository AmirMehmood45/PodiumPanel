<?php

namespace Tests\Feature;

use App\Mail\TemplatedEmail;
use App\Models\ClientService;
use App\Models\Domain;
use App\Models\EmailTemplate;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\Ticket;
use App\Models\User;
use App\Services\NotificationService;
use App\Services\ProvisioningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Mockery;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EmailTemplateNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_invoice_template_is_rendered_and_queued(): void
    {
        Mail::fake();

        EmailTemplate::create([
            'name' => 'invoice_generated',
            'subject' => 'Invoice {{ invoice.number }} ready for {{ client.name }}',
            'body' => 'Pay {{ invoice.currency }} {{ invoice.total }} by {{ invoice.due_date }}.',
            'description' => 'Invoice generated notice.',
        ]);

        $user = User::factory()->create(['name' => 'Client One']);
        $invoice = Invoice::create([
            'user_id' => $user->id,
            'status' => 'unpaid',
            'subtotal' => 42.5,
            'tax' => 0,
            'total' => 42.5,
            'currency' => 'USD',
            'due_date' => now()->addWeek()->toDateString(),
        ]);

        $sent = app(NotificationService::class)->sendInvoiceGenerated($invoice);

        $this->assertTrue($sent);

        Mail::assertQueued(TemplatedEmail::class, function (TemplatedEmail $mail) use ($invoice, $user): bool {
            return $mail->hasTo($user->email)
                && $mail->subjectLine === "Invoice {$invoice->invoice_number} ready for Client One"
                && str_contains($mail->bodyText, 'Pay USD 42.50 by')
                && !str_contains($mail->bodyText, '{{');
        });
    }

    public function test_daily_automation_queues_invoice_generated_email(): void
    {
        Mail::fake();

        EmailTemplate::create([
            'name' => 'invoice_generated',
            'subject' => 'Renewal invoice {{ invoice.number }}',
            'body' => 'Hello {{ client.name }}, {{ invoice.currency }} {{ invoice.total }} is due.',
        ]);

        $service = $this->createBillableService([
            'recurring_amount' => 25,
            'next_due_date' => now()->addDays(10)->toDateString(),
        ]);

        $this->app->instance(ProvisioningService::class, Mockery::mock(ProvisioningService::class));

        $this->artisan('whmcs:daily')
            ->expectsOutputToContain('Generated Invoice #')
            ->assertExitCode(0);

        $invoice = Invoice::query()->sole();

        Mail::assertQueued(TemplatedEmail::class, function (TemplatedEmail $mail) use ($invoice, $service): bool {
            return $mail->hasTo($service->user->email)
                && $mail->subjectLine === "Renewal invoice {$invoice->invoice_number}"
                && str_contains($mail->bodyText, 'USD 25.00 is due.');
        });
    }

    public function test_domain_expiry_alert_template_is_rendered_and_queued(): void
    {
        Mail::fake();

        EmailTemplate::create([
            'name' => 'domain_expiry_alert',
            'subject' => '{{ domain.name }} expires in {{ domain.days }} days',
            'body' => 'Renew {{ domain.name }} before {{ domain.expiry_date }}.',
        ]);

        $client = User::factory()->create();
        $domain = Domain::create([
            'user_id' => $client->id,
            'domain_name' => 'template-alert.test',
            'status' => 'active',
            'expiry_date' => '2026-07-31',
            'auto_renew' => true,
            'recurring_amount' => 12,
        ]);

        $sent = app(NotificationService::class)->sendDomainExpiryAlert($domain, 30);

        $this->assertTrue($sent);

        Mail::assertQueued(TemplatedEmail::class, function (TemplatedEmail $mail) use ($client): bool {
            return $mail->hasTo($client->email)
                && $mail->subjectLine === 'template-alert.test expires in 30 days'
                && str_contains($mail->bodyText, 'Renew template-alert.test before Jul 31, 2026.');
        });
    }

    public function test_admin_ticket_reply_queues_ticket_reply_email(): void
    {
        Mail::fake();

        Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);

        EmailTemplate::create([
            'name' => 'ticket_reply',
            'subject' => 'Ticket {{ ticket.id }} updated',
            'body' => '{{ client.name }}: {{ ticket.subject }} is {{ ticket.status }}. {{ reply.message }}',
        ]);

        $admin = User::factory()->create();
        $admin->assignRole('super-admin');
        $client = User::factory()->create(['name' => 'Client Two']);

        $ticket = Ticket::create([
            'user_id' => $client->id,
            'department' => 'support',
            'subject' => 'Need help',
            'status' => 'open',
            'priority' => 'medium',
        ]);

        $this->actingAs($admin)
            ->from(route('admin.tickets.show', $ticket))
            ->post(route('admin.tickets.reply', $ticket), [
                'message' => 'We fixed this for you.',
                'status' => 'answered',
            ])
            ->assertRedirect(route('admin.tickets.show', $ticket));

        Mail::assertQueued(TemplatedEmail::class, function (TemplatedEmail $mail) use ($client, $ticket): bool {
            return $mail->hasTo($client->email)
                && $mail->subjectLine === "Ticket {$ticket->id} updated"
                && str_contains($mail->bodyText, 'Client Two: Need help is answered.')
                && str_contains($mail->bodyText, 'We fixed this for you.');
        });
    }

    private function createBillableService(array $attributes = []): ClientService
    {
        $user = User::factory()->create(['name' => 'Client Three']);
        $product = Product::create([
            'name' => 'Starter Hosting',
            'type' => 'hosting',
            'description' => 'Starter plan',
        ]);

        return ClientService::create(array_merge([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'domain' => 'example.test',
            'status' => 'active',
            'billing_cycle' => 'monthly',
            'recurring_amount' => 10,
            'next_due_date' => now()->addDays(10)->toDateString(),
        ], $attributes));
    }
}
