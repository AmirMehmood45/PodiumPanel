<?php

use Illuminate\Support\Facades\Route;
use Modules\ExamplePlugin\Http\Controllers\ExamplePluginController;

Route::middleware(['auth:sanctum', 'can:manage settings'])
    ->prefix('v1/admin/modules/example-plugin')
    ->name('admin.modules.example-plugin.')
    ->group(function () {
        Route::get('/', [ExamplePluginController::class, 'status'])->name('status');
    });
