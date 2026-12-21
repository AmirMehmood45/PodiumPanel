<?php

use Illuminate\Support\Facades\Route;
use Modules\ExamplePlugin\Http\Controllers\ExamplePluginController;

Route::middleware(['auth', 'verified', 'can:manage settings'])
    ->prefix('admin/modules/example-plugin')
    ->name('admin.modules.example-plugin.')
    ->group(function () {
        Route::get('/', [ExamplePluginController::class, 'index'])->name('index');
    });
