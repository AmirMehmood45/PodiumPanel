<?php

namespace App\Services;

class PaymentRefundResult
{
    public function __construct(
        public readonly bool $successful,
        public readonly array $refundTransactions = [],
        public readonly ?string $failureMessage = null,
    ) {
    }

    public static function success(array $refundTransactions): self
    {
        return new self(true, $refundTransactions);
    }

    public static function failure(string $message): self
    {
        return new self(false, [], $message);
    }
}
