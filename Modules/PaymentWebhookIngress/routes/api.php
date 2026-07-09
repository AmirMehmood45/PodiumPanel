<?php

use Illuminate\Support\Facades\Route;
use Modules\PaymentWebhookIngress\Http\Controllers\PaymentWebhookIngressController;

Route::middleware(['auth:sanctum'])->prefix('v1')->group(function () {
    Route::apiResource('paymentwebhookingresses', PaymentWebhookIngressController::class)->names('paymentwebhookingress');
});
