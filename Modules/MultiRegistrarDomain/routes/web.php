<?php

use Illuminate\Support\Facades\Route;
use Modules\MultiRegistrarDomain\Http\Controllers\MultiRegistrarDomainController;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::resource('multiregistrardomains', MultiRegistrarDomainController::class)->names('multiregistrardomain');
});
