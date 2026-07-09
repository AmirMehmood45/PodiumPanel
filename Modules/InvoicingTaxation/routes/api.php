<?php

use Illuminate\Support\Facades\Route;
use Modules\InvoicingTaxation\Http\Controllers\InvoicingTaxationController;

Route::middleware(['auth:sanctum'])->prefix('v1')->group(function () {
    Route::apiResource('invoicingtaxations', InvoicingTaxationController::class)->names('invoicingtaxation');
});
