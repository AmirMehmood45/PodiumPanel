<?php

use Illuminate\Support\Facades\Route;
use Modules\ModuleInstaller\Http\Controllers\ModuleInstallerController;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::resource('moduleinstallers', ModuleInstallerController::class)->names('moduleinstaller');
});
