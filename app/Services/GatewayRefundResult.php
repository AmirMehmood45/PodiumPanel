<?php

namespace App\Services;

class GatewayRefundResult
{
    public function __construct(
        public readonly bool $successful,
        public readonly ?string $refundId = null,
        public readonly ?string $status = null,
        public readonly ?float $amount = null,
        public readonly ?string $currency = null,
        public readonly ?string $failureMessage = null,
        public readonly array $payload = [],
    ) {
    }

    public static function success(
        string $refundId,
        string $status,
        float $amount,
        string $currency,
        array $payload = [],
    ): self {
        return new self(true, $refundId, $status, $amount, strtoupper($currency), null, $payload);
    }

    public static function failure(string $message, array $payload = []): self
    {
        return new self(false, null, null, null, null, $message, $payload);
    }
}
