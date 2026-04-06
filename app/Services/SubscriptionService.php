<?php

namespace App\Services;

use App\Contracts\PaymentGateway;
use App\Enums\BillingCycle;
use App\Enums\ChargeStatus;
use App\Enums\ChargeType;
use App\Enums\SubscriptionStatus;
use App\Models\PlanPrice;
use App\Models\Subscription;
use App\Models\SubscriptionCharge;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class SubscriptionService
{
    public function __construct(
        private readonly PaymentGateway $paymentGateway,
    ) {}

    public function subscribe(User $user, PlanPrice $planPrice): Subscription
    {
        $plan = $planPrice->plan;
        if (! $plan->is_active) {
            throw new \InvalidArgumentException('Plan is not available.');
        }

        return DB::transaction(function () use ($user, $planPrice, $plan) {
            $now = CarbonImmutable::now();
            $trialDays = (int) $plan->trial_days;

            if ($trialDays > 0) {
                return Subscription::create([
                    'user_id' => $user->id,
                    'subscription_plan_id' => $plan->id,
                    'billing_cycle' => $planPrice->billing_cycle,
                    'currency' => strtoupper($planPrice->currency),
                    'price_amount' => $planPrice->amount,
                    'status' => SubscriptionStatus::Trialing,
                    'trial_ends_at' => $now->addDays($trialDays),
                    'starts_at' => null,
                    'ends_at' => null,
                    'grace_period_ends_at' => null,
                    'canceled_at' => null,
                ]);
            }

            $endsAt = $this->periodEnd($now, $planPrice->billing_cycle);

            return Subscription::create([
                'user_id' => $user->id,
                'subscription_plan_id' => $plan->id,
                'billing_cycle' => $planPrice->billing_cycle,
                'currency' => strtoupper($planPrice->currency),
                'price_amount' => $planPrice->amount,
                'status' => SubscriptionStatus::Active,
                'trial_ends_at' => null,
                'starts_at' => $now,
                'ends_at' => $endsAt,
                'grace_period_ends_at' => null,
                'canceled_at' => null,
            ]);
        });
    }

    public function cancel(Subscription $subscription): void
    {
        if ($subscription->status === SubscriptionStatus::Canceled) {
            return;
        }

        $now = CarbonImmutable::now();
        $subscription->update([
            'status' => SubscriptionStatus::Canceled,
            'canceled_at' => $now,
            'ends_at' => $now,
            'grace_period_ends_at' => null,
            'trial_ends_at' => null,
        ]);
    }

    public function processExpiredTrials(): int
    {
        $count = 0;
        $now = CarbonImmutable::now();

        Subscription::query()
            ->where('status', SubscriptionStatus::Trialing)
            ->whereNotNull('trial_ends_at')
            ->where('trial_ends_at', '<=', $now)
            ->orderBy('id')
            ->each(function (Subscription $subscription) use (&$count) {
                $this->finalizeTrial($subscription);
                $count++;
            });

        return $count;
    }

    public function processGracePeriods(): int
    {
        $count = 0;
        $now = CarbonImmutable::now();

        Subscription::query()
            ->where('status', SubscriptionStatus::PastDue)
            ->whereNotNull('grace_period_ends_at')
            ->where('grace_period_ends_at', '<=', $now)
            ->orderBy('id')
            ->each(function (Subscription $subscription) use (&$count) {
                $this->cancel($subscription);
                $count++;
            });

        return $count;
    }

    public function processRenewals(): int
    {
        $count = 0;
        $now = CarbonImmutable::now();

        Subscription::query()
            ->where('status', SubscriptionStatus::Active)
            ->whereNotNull('ends_at')
            ->where('ends_at', '<=', $now)
            ->orderBy('id')
            ->each(function (Subscription $subscription) use (&$count) {
                $this->renewOrPastDue($subscription);
                $count++;
            });

        return $count;
    }

    private function finalizeTrial(Subscription $subscription): void
    {
        DB::transaction(function () use ($subscription) {
            $subscription->refresh();
            if ($subscription->status !== SubscriptionStatus::Trialing) {
                return;
            }

            $ref = 'trial_'.$subscription->id.'_'.time();
            $result = $this->paymentGateway->charge($subscription, $ref);

            if ($result->success) {
                $this->recordCharge($subscription, ChargeType::TrialConversion, ChargeStatus::Succeeded, $result);
                $now = CarbonImmutable::now();
                $subscription->update([
                    'status' => SubscriptionStatus::Active,
                    'starts_at' => $now,
                    'ends_at' => $this->periodEnd($now, $subscription->billing_cycle),
                    'trial_ends_at' => null,
                    'grace_period_ends_at' => null,
                ]);
            } else {
                $this->recordCharge($subscription, ChargeType::TrialConversion, ChargeStatus::Failed, $result);
                $now = CarbonImmutable::now();
                $subscription->update([
                    'status' => SubscriptionStatus::PastDue,
                    'grace_period_ends_at' => $now->addDays($this->graceDays()),
                    'trial_ends_at' => null,
                ]);
            }
        });
    }

    private function renewOrPastDue(Subscription $subscription): void
    {
        DB::transaction(function () use ($subscription) {
            $subscription->refresh();
            if ($subscription->status !== SubscriptionStatus::Active) {
                return;
            }
            if ($subscription->ends_at === null || $subscription->ends_at->isFuture()) {
                return;
            }

            $ref = 'renew_'.$subscription->id.'_'.time();
            $result = $this->paymentGateway->charge($subscription, $ref);

            if ($result->success) {
                $this->recordCharge($subscription, ChargeType::Renewal, ChargeStatus::Succeeded, $result);
                $base = CarbonImmutable::now();
                $subscription->update([
                    'status' => SubscriptionStatus::Active,
                    'ends_at' => $this->periodEnd($base, $subscription->billing_cycle),
                    'grace_period_ends_at' => null,
                ]);
            } else {
                $this->recordCharge($subscription, ChargeType::Renewal, ChargeStatus::Failed, $result);
                $now = CarbonImmutable::now();
                $subscription->update([
                    'status' => SubscriptionStatus::PastDue,
                    'grace_period_ends_at' => $now->addDays($this->graceDays()),
                ]);
            }
        });
    }

    /**
     * Manual recovery while past_due: successful charge returns subscription to active.
     */
    public function attemptRecoveryPayment(Subscription $subscription): bool
    {
        if ($subscription->status !== SubscriptionStatus::PastDue) {
            throw new \InvalidArgumentException('Subscription is not in past_due state.');
        }

        return DB::transaction(function () use ($subscription) {
            $subscription->refresh();
            if ($subscription->status !== SubscriptionStatus::PastDue) {
                return false;
            }

            $ref = 'recovery_'.$subscription->id.'_'.time();
            $result = $this->paymentGateway->charge($subscription, $ref);

            if ($result->success) {
                $this->recordCharge($subscription, ChargeType::Recovery, ChargeStatus::Succeeded, $result);
                $now = CarbonImmutable::now();
                $subscription->update([
                    'status' => SubscriptionStatus::Active,
                    'grace_period_ends_at' => null,
                    'ends_at' => $this->periodEnd($now, $subscription->billing_cycle),
                ]);

                return true;
            }

            $this->recordCharge($subscription, ChargeType::Recovery, ChargeStatus::Failed, $result);

            return false;
        });
    }

    private function recordCharge(
        Subscription $subscription,
        ChargeType $type,
        ChargeStatus $status,
        \App\Contracts\PaymentResult $result,
    ): SubscriptionCharge {
        return SubscriptionCharge::create([
            'subscription_id' => $subscription->id,
            'type' => $type,
            'status' => $status,
            'amount' => $subscription->price_amount,
            'currency' => $subscription->currency,
            'gateway_reference' => $result->gatewayReference,
            'failure_reason' => $result->failureReason,
            'processed_at' => now(),
        ]);
    }

    private function periodEnd(CarbonImmutable $from, BillingCycle $cycle): CarbonImmutable
    {
        return match ($cycle) {
            BillingCycle::Monthly => $from->addMonth(),
            BillingCycle::Yearly => $from->addYear(),
        };
    }

    private function graceDays(): int
    {
        return max(1, (int) config('subscription.grace_period_days', 3));
    }
}
