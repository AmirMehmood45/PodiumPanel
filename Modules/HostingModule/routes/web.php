<?php

use Illuminate\Support\Facades\Route;
use Modules\HostingModule\Http\Controllers\HostingModuleController;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::resource('hostingmodules', HostingModuleController::class)->names('hostingmodule');
});
