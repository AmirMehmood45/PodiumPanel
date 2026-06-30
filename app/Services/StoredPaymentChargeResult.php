<?php

namespace App\Services;

class StoredPaymentChargeResult
{
    private function __construct(
        public readonly bool $successful,
        public readonly ?string $transactionId = null,
        public readonly ?float $amount = null,
        public readonly ?string $currency = null,
        public readonly ?string $failureMessage = null,
    ) {
    }

    public static function success(string $transactionId, float $amount, string $currency): self
    {
        return new self(true, $transactionId, $amount, strtoupper($currency));
    }

    public static function failure(string $message): self
    {
        return new self(false, failureMessage: $message);
    }
}
