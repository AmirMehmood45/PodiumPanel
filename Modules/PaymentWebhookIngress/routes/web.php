<?php

use Illuminate\Support\Facades\Route;
use Modules\PaymentWebhookIngress\Http\Controllers\PaymentWebhookIngressController;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::resource('paymentwebhookingresses', PaymentWebhookIngressController::class)->names('paymentwebhookingress');
});
