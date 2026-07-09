<?php

use Illuminate\Support\Facades\Route;
use Modules\MultiRegistrarDomain\Http\Controllers\MultiRegistrarDomainController;

Route::middleware(['auth:sanctum'])->prefix('v1')->group(function () {
    Route::apiResource('multiregistrardomains', MultiRegistrarDomainController::class)->names('multiregistrardomain');
});
