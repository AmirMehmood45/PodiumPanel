<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Application API Routes
|--------------------------------------------------------------------------
*/

// Authentication Route (using Sanctum)
Route::post('/login', [\App\Http\Controllers\AuthController::class, 'login']);

$registerApiContractRoutes = function (): void {
    /*
    |--------------------------------------------------------------------------
    | Client Dashboard Routes
    |--------------------------------------------------------------------------
    */
    Route::prefix('client')->group(function () {
        // Billing & Invoices
        Route::get('invoices', [\App\Http\Controllers\Api\Client\InvoiceController::class, 'index']);
        Route::get('invoices/{invoice}', [\App\Http\Controllers\Api\Client\InvoiceController::class, 'show']);
        Route::post('invoices/{invoice}/pay', [\App\Http\Controllers\Api\Client\InvoiceController::class, 'pay']);

        // Services & Provisioning
        Route::get('services', [\App\Http\Controllers\Api\Client\ServiceController::class, 'index']);
        Route::get('services/{service}', [\App\Http\Controllers\Api\Client\ServiceController::class, 'show']);
        Route::post('services/order', [\App\Http\Controllers\Api\Client\ServiceController::class, 'order']);

        // Domains
        Route::get('domains', [\App\Http\Controllers\Api\Client\DomainController::class, 'index']);
        Route::get('domains/{domain}', [\App\Http\Controllers\Api\Client\DomainController::class, 'show']);

        // Orders
        Route::get('orders', [\App\Http\Controllers\Api\Client\OrderController::class, 'index']);
        Route::get('orders/{order}', [\App\Http\Controllers\Api\Client\OrderController::class, 'show']);

        // Support Tickets
        Route::get('tickets', [\App\Http\Controllers\Api\Client\TicketController::class, 'index']);
        Route::post('tickets', [\App\Http\Controllers\Api\Client\TicketController::class, 'store']);
        Route::post('tickets/{ticket}/reply', [\App\Http\Controllers\Api\Client\TicketController::class, 'reply']);
    });

    /*
    |--------------------------------------------------------------------------
    | Admin Panel Routes
    |--------------------------------------------------------------------------
    */
    Route::prefix('admin')->group(function () {
        // Billing Management
        Route::get('invoices', [\App\Http\Controllers\Api\Admin\InvoiceController::class, 'index'])->middleware('permission:view_invoices');
        Route::post('invoices', [\App\Http\Controllers\Api\Admin\InvoiceController::class, 'store'])->middleware('permission:manage_invoices');
        Route::post('invoices/{invoice}/refund', [\App\Http\Controllers\Api\Admin\InvoiceController::class, 'refund'])->middleware('permission:manage_invoices');

        // Order Management
        Route::get('orders', [\App\Http\Controllers\Api\Admin\OrderController::class, 'index'])->middleware('permission:view_orders');
        Route::get('orders/{order}', [\App\Http\Controllers\Api\Admin\OrderController::class, 'show'])->middleware('permission:view_orders');
        Route::post('orders/{order}/approve', [\App\Http\Controllers\Api\Admin\OrderController::class, 'approve'])->middleware('permission:manage_orders');
        Route::post('orders/{order}/cancel', [\App\Http\Controllers\Api\Admin\OrderController::class, 'cancel'])->middleware('permission:manage_orders');

        // Domain Management
        Route::get('domains', [\App\Http\Controllers\Api\Admin\DomainController::class, 'index'])->middleware('permission:view_domains');
        Route::get('domains/{domain}', [\App\Http\Controllers\Api\Admin\DomainController::class, 'show'])->middleware('permission:view_domains');

        // Service Management
        Route::get('services', [\App\Http\Controllers\Api\Admin\ServiceController::class, 'index'])->middleware('permission:view_services');
        Route::get('services/{service}', [\App\Http\Controllers\Api\Admin\ServiceController::class, 'show'])->middleware('permission:view_services');

        // Server Management
        Route::get('servers', [\App\Http\Controllers\Api\Admin\ServerController::class, 'index'])->middleware('permission:manage_servers');
        Route::post('servers', [\App\Http\Controllers\Api\Admin\ServerController::class, 'store'])->middleware('permission:manage_servers');

        // AI Support Center
        Route::get('tickets', [\App\Http\Controllers\Api\Admin\TicketController::class, 'index'])->middleware('permission:view_tickets');
        Route::post('tickets/{ticket}/summarize', [\App\Http\Controllers\Api\Admin\TicketController::class, 'summarize'])->middleware('permission:view_tickets');
        Route::post('tickets/{ticket}/reply', [\App\Http\Controllers\Api\Admin\TicketController::class, 'reply'])->middleware('permission:reply_tickets');
        Route::post('tickets/{ticket}/ai-draft', [\App\Http\Controllers\Api\Admin\TicketController::class, 'generateAiDraft'])->middleware('permission:reply_tickets');

        // Products & Pricing
        Route::get('products', [\App\Http\Controllers\Api\Admin\ProductController::class, 'index'])->middleware('permission:manage_products');
        Route::post('products', [\App\Http\Controllers\Api\Admin\ProductController::class, 'store'])->middleware('permission:manage_products');

        // Webhook Subscriptions
        Route::get('webhooks', [\App\Http\Controllers\Api\Admin\WebhookSubscriptionController::class, 'index'])->middleware('can:manage settings');
        Route::post('webhooks', [\App\Http\Controllers\Api\Admin\WebhookSubscriptionController::class, 'store'])->middleware('can:manage settings');
        Route::get('webhooks/{webhook}', [\App\Http\Controllers\Api\Admin\WebhookSubscriptionController::class, 'show'])->middleware('can:manage settings');
        Route::put('webhooks/{webhook}', [\App\Http\Controllers\Api\Admin\WebhookSubscriptionController::class, 'update'])->middleware('can:manage settings');
        Route::delete('webhooks/{webhook}', [\App\Http\Controllers\Api\Admin\WebhookSubscriptionController::class, 'destroy'])->middleware('can:manage settings');
        Route::post('webhooks/{webhook}/test', [\App\Http\Controllers\Api\Admin\WebhookSubscriptionController::class, 'test'])->middleware('can:manage settings');
        Route::post('webhooks/{webhook}/deliveries/{delivery}/retry', [\App\Http\Controllers\Api\Admin\WebhookSubscriptionController::class, 'retry'])->middleware('can:manage settings');

        // Module Marketplace
        Route::get('module-marketplace', [\App\Http\Controllers\Api\Admin\ModuleMarketplaceController::class, 'index'])->middleware('can:manage settings');
        Route::post('module-marketplace/install', [\App\Http\Controllers\Api\Admin\ModuleMarketplaceController::class, 'install'])->middleware('can:manage settings');
        Route::post('module-marketplace/{module}/enable', [\App\Http\Controllers\Api\Admin\ModuleMarketplaceController::class, 'enable'])->middleware('can:manage settings');
        Route::post('module-marketplace/{module}/disable', [\App\Http\Controllers\Api\Admin\ModuleMarketplaceController::class, 'disable'])->middleware('can:manage settings');
    });
};

// Protected Routes
Route::middleware(['auth:sanctum', 'zero.trust'])->group(function () use ($registerApiContractRoutes): void {

    // Logged in User info
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    $registerApiContractRoutes();
    Route::prefix('v1')->group($registerApiContractRoutes);
});
