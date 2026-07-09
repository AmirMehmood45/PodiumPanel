<?php

use Illuminate\Support\Facades\Route;
use Modules\SupportImapPiping\Http\Controllers\SupportImapPipingController;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::resource('supportimappipings', SupportImapPipingController::class)->names('supportimappiping');
});
