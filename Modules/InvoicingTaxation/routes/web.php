<?php

use Illuminate\Support\Facades\Route;
use Modules\InvoicingTaxation\Http\Controllers\InvoicingTaxationController;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::resource('invoicingtaxations', InvoicingTaxationController::class)->names('invoicingtaxation');
});
