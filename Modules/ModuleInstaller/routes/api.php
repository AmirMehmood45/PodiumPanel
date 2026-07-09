<?php

use Illuminate\Support\Facades\Route;
use Modules\ModuleInstaller\Http\Controllers\ModuleInstallerController;

Route::middleware(['auth:sanctum'])->prefix('v1')->group(function () {
    Route::apiResource('moduleinstallers', ModuleInstallerController::class)->names('moduleinstaller');
});
