<?php

use Illuminate\Support\Facades\Route;
use Modules\ProrationUpgrades\Http\Controllers\ProrationUpgradesController;

Route::middleware(['auth:sanctum'])->prefix('v1')->group(function () {
    Route::apiResource('prorationupgrades', ProrationUpgradesController::class)->names('prorationupgrades');
});
