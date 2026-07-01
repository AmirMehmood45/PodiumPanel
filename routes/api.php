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

// Protected Routes
Route::middleware(['auth:sanctum', 'zero.trust'])->group(function () {
    
    // Logged in User info
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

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
    });

});
