<?php

use Illuminate\Support\Facades\Route;
use Modules\ProrationUpgrades\Http\Controllers\ProrationUpgradesController;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::resource('prorationupgrades', ProrationUpgradesController::class)->names('prorationupgrades');
});
