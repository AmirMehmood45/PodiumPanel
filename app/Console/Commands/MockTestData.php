<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use App\Models\Server;
use App\Models\Product;
use App\Models\ClientService;
use App\Models\UptimeMonitor;
use Illuminate\Support\Str;

class MockTestData extends Command
{
    protected $signature = 'app:mock-data {email?}';
    protected $description = 'Creates mock servers, products, and an active service for testing the dashboard.';

    public function handle()
    {
        $mockPassword = Str::random(48);
        $mockServicePassword = Str::random(32);

        $user = User::firstOrCreate(
            ['email' => 'client@mock.com'],
            [
                'name' => 'Mock Client',
                'password' => \Illuminate\Support\Facades\Hash::make($mockPassword)
            ]
        );

        $clientRole = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'client']);
        $user->assignRole($clientRole);

        $this->info("Creating mock data for user: {$user->email}");

        // 1. Create a Fake Server
        $server = Server::firstOrCreate(
            ['hostname' => 'server.mockhost.local'],
            [
                'name' => 'Mock WHM Server',
                'ip_address' => '127.0.0.1',
                'api_token' => Str::random(48),
                'status' => 'active',
                'max_accounts' => 100,
            ]
        );

        // 2. Create a Fake Product
        $product = Product::firstOrCreate(
            ['name' => 'Enterprise Hosting (Mock)'],
            [
                'description' => 'A mock product for testing.',
                'type' => 'hosting'
            ]
        );

        // 3. Create an Active Service for the User
        $service = ClientService::firstOrCreate(
            [
                'user_id' => $user->id,
                'product_id' => $product->id,
                'domain' => 'my-mock-website.com'
            ],
            [
                'server_id' => $server->id,
                'status' => 'active',
                'billing_cycle' => 'monthly',
                'recurring_amount' => 49.99,
                'next_due_date' => now()->addMonth(),
                'username' => 'mockuser',
                'password' => $mockServicePassword
            ]
        );

        // 4. Create a Fake Uptime Monitor for that Service
        UptimeMonitor::firstOrCreate(
            [
                'client_service_id' => $service->id,
                'url' => 'https://my-mock-website.com'
            ],
            [
                'status' => 'up',
                'last_status_code' => 200,
                'last_checked_at' => now()->subMinutes(2)
            ]
        );

        // 5. Create Mock Invoices
        $invoice1 = \App\Models\Invoice::firstOrCreate(
            ['user_id' => $user->id, 'status' => 'paid'],
            [
                'total' => 49.99,
                'due_date' => now()->subDays(10),
                'paid_at' => now()->subDays(9)
            ]
        );

        \App\Models\InvoiceItem::firstOrCreate(
            ['invoice_id' => $invoice1->id, 'description' => 'Enterprise Hosting (Mock) - 1 Month'],
            ['amount' => 49.99]
        );

        $invoice2 = \App\Models\Invoice::firstOrCreate(
            ['user_id' => $user->id, 'status' => 'unpaid'],
            [
                'total' => 49.99,
                'due_date' => now()->addDays(20),
                'paid_at' => null
            ]
        );

        \App\Models\InvoiceItem::firstOrCreate(
            ['invoice_id' => $invoice2->id, 'description' => 'Enterprise Hosting (Mock) - 1 Month (Upcoming)'],
            ['amount' => 49.99]
        );

        // 6. Create a Mock Support Ticket
        $ticket = \App\Models\Ticket::firstOrCreate(
            [
                'user_id' => $user->id,
                'subject' => 'SSL Certificate not installing automatically',
            ],
            [
                'department' => 'technical',
                'status' => 'open',
                'priority' => 'high'
            ]
        );

        \App\Models\TicketReply::firstOrCreate(
            ['ticket_id' => $ticket->id, 'user_id' => $user->id],
            ['message' => 'Hello, I recently purchased the Premium Hosting package. I am trying to install an SSL certificate but it says it is failing. Can you please look into this? My domain is my-mock-website.com.']
        );

        $this->info("Mock data successfully created! Refresh your dashboard to see the active service, invoices, and uptime monitors.");
    }
}
