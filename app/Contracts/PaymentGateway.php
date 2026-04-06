<?php

namespace App\Contracts;

use App\Models\Subscription;

interface PaymentGateway
{
    /**
     * Attempt to collect the subscription's current period amount.
     */
    public function charge(Subscription $subscription, string $reference): PaymentResult;
}
