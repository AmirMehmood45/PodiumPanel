<?php

use Illuminate\Support\Facades\Route;
use Modules\JobQueueObservability\Http\Controllers\JobQueueObservabilityController;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::resource('jobqueueobservabilities', JobQueueObservabilityController::class)->names('jobqueueobservability');
});
