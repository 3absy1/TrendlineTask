<?php

namespace App\Contracts;

final readonly class PaymentResult
{
    public function __construct(
        public bool $success,
        public ?string $gatewayReference = null,
        public ?string $failureReason = null,
    ) {}
}
