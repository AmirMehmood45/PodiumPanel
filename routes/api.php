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
        Route::get('invoices', [\App\Http\Controllers\Client\InvoiceController::class, 'index']);
        Route::get('invoices/{id}', [\App\Http\Controllers\Client\InvoiceController::class, 'show']);
        Route::post('invoices/{id}/pay', [\App\Http\Controllers\Client\InvoiceController::class, 'pay']);
        
        // Services & Provisioning
        Route::get('services', [\App\Http\Controllers\Client\ServiceController::class, 'index']);
        Route::get('services/{id}', [\App\Http\Controllers\Client\ServiceController::class, 'show']);
        Route::post('services/{id}/upgrade', [\App\Http\Controllers\Client\ServiceController::class, 'upgrade']);
        Route::post('services/order', [\App\Http\Controllers\Client\ServiceController::class, 'order']);

        // Support Tickets
        Route::get('tickets', [\App\Http\Controllers\Client\TicketController::class, 'index']);
        Route::post('tickets', [\App\Http\Controllers\Client\TicketController::class, 'store']);
        Route::post('tickets/{id}/reply', [\App\Http\Controllers\Client\TicketController::class, 'reply']);
    });

    /*
    |--------------------------------------------------------------------------
    | Admin Panel Routes
    |--------------------------------------------------------------------------
    */
    Route::prefix('admin')->group(function () {
        // Billing Management
        Route::get('invoices', [\App\Http\Controllers\Admin\InvoiceController::class, 'index'])->middleware('permission:view_invoices');
        Route::post('invoices', [\App\Http\Controllers\Admin\InvoiceController::class, 'store'])->middleware('permission:manage_invoices');
        Route::post('invoices/{id}/refund', [\App\Http\Controllers\Admin\InvoiceController::class, 'refund'])->middleware('permission:manage_invoices');

        // Server Management
        Route::get('servers', [\App\Http\Controllers\Admin\ServerController::class, 'index'])->middleware('permission:manage_servers');
        Route::post('servers', [\App\Http\Controllers\Admin\ServerController::class, 'store'])->middleware('permission:manage_servers');

        // AI Support Center
        Route::get('tickets', [\App\Http\Controllers\Admin\TicketController::class, 'index'])->middleware('permission:view_tickets');
        Route::post('tickets/{id}/summarize', [\App\Http\Controllers\Admin\TicketController::class, 'summarize'])->middleware('permission:view_tickets');
        Route::post('tickets/{id}/reply', [\App\Http\Controllers\Admin\TicketController::class, 'reply'])->middleware('permission:reply_tickets');
        Route::post('tickets/{id}/ai-draft', [\App\Http\Controllers\Admin\TicketController::class, 'generateAiDraft'])->middleware('permission:reply_tickets');

        // Products & Pricing
        Route::get('products', [\App\Http\Controllers\Admin\ProductController::class, 'index'])->middleware('permission:manage_products');
        Route::post('products', [\App\Http\Controllers\Admin\ProductController::class, 'store'])->middleware('permission:manage_products');
    });

});
