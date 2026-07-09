<?php

use Illuminate\Support\Facades\Route;
use Modules\SupportImapPiping\Http\Controllers\SupportImapPipingController;

Route::middleware(['auth:sanctum'])->prefix('v1')->group(function () {
    Route::apiResource('supportimappipings', SupportImapPipingController::class)->names('supportimappiping');
});
