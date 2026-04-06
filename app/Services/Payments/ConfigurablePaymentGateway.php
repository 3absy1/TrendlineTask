<?php

namespace App\Services\Payments;

use App\Contracts\PaymentGateway;
use App\Contracts\PaymentResult;
use App\Models\Subscription;

/**
 * Swappable with a real PSP (Stripe, Checkout.com, etc.). Uses subscription meta
 * `next_charge_outcome` = success|failure when set, so QA can drive paths without card data.
 */
final class ConfigurablePaymentGateway implements PaymentGateway
{
    public function charge(Subscription $subscription, string $reference): PaymentResult
    {
        $outcome = $subscription->nextChargeOutcome();

        if ($outcome === 'failure') {
            return new PaymentResult(
                success: false,
                gatewayReference: null,
                failureReason: 'charge_declined',
            );
        }

        return new PaymentResult(
            success: true,
            gatewayReference: 'gw_'.$reference.'_'.bin2hex(random_bytes(6)),
            failureReason: null,
        );
    }
}
