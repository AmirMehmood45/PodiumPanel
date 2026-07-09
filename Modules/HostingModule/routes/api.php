<?php

use Illuminate\Support\Facades\Route;
use Modules\HostingModule\Http\Controllers\HostingModuleController;

Route::middleware(['auth:sanctum'])->prefix('v1')->group(function () {
    Route::apiResource('hostingmodules', HostingModuleController::class)->names('hostingmodule');
});
