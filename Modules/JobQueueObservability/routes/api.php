<?php

use Illuminate\Support\Facades\Route;
use Modules\JobQueueObservability\Http\Controllers\JobQueueObservabilityController;

Route::middleware(['auth:sanctum'])->prefix('v1')->group(function () {
    Route::apiResource('jobqueueobservabilities', JobQueueObservabilityController::class)->names('jobqueueobservability');
});
