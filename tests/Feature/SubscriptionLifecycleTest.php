<?php

namespace Tests\Feature;

use App\Enums\BillingCycle;
use App\Enums\SubscriptionStatus;
use App\Models\PlanPrice;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubscriptionLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private function bearerHeaders(User $user): array
    {
        $token = auth('api')->login($user);

        return ['Authorization' => 'Bearer '.$token];
    }

    private function makePlanWithPrice(int $trialDays = 7): PlanPrice
    {
        $plan = SubscriptionPlan::query()->create([
            'name' => 'API Plan',
            'slug' => 'api-plan-'.uniqid(),
            'trial_days' => $trialDays,
            'is_active' => true,
        ]);

        return $plan->prices()->create([
            'billing_cycle' => BillingCycle::Monthly,
            'currency' => 'USD',
            'amount' => 10.00,
        ]);
    }

    public function test_subscribe_with_trial_sets_trialing(): void
    {
        $user = User::factory()->create();
        $price = $this->makePlanWithPrice(7);

        $response = $this->withHeaders($this->bearerHeaders($user))->postJson('/api/v1/subscriptions', [
            'plan_price_id' => $price->id,
        ]);

        $response->assertCreated();
        $response->assertJsonPath('data.status', 'trialing');
        $this->assertNotNull($response->json('data.trial_ends_at'));
        $this->assertTrue($response->json('data.has_access'));
    }

    public function test_subscribe_without_trial_sets_active_and_ends_at(): void
    {
        $user = User::factory()->create();
        $price = $this->makePlanWithPrice(0);

        $response = $this->withHeaders($this->bearerHeaders($user))->postJson('/api/v1/subscriptions', [
            'plan_price_id' => $price->id,
        ]);

        $response->assertCreated();
        $response->assertJsonPath('data.status', 'active');
        $this->assertNotNull($response->json('data.ends_at'));
        $this->assertTrue($response->json('data.has_access'));
    }

    public function test_expired_trial_success_becomes_active(): void
    {
        $user = User::factory()->create();
        $price = $this->makePlanWithPrice(1);

        $this->withHeaders($this->bearerHeaders($user))->postJson('/api/v1/subscriptions', [
            'plan_price_id' => $price->id,
        ])->assertCreated();

        $sub = Subscription::query()->where('user_id', $user->id)->firstOrFail();
        $sub->update(['trial_ends_at' => CarbonImmutable::now()->subDay()]);

        $this->artisan('subscriptions:process')->assertSuccessful();

        $sub->refresh();
        $this->assertSame(SubscriptionStatus::Active, $sub->status);
        $this->assertNotNull($sub->ends_at);
    }

    public function test_expired_trial_failure_becomes_past_due_with_grace(): void
    {
        $user = User::factory()->create();
        $price = $this->makePlanWithPrice(1);

        $this->withHeaders($this->bearerHeaders($user))->postJson('/api/v1/subscriptions', [
            'plan_price_id' => $price->id,
        ])->assertCreated();

        $sub = Subscription::query()->where('user_id', $user->id)->firstOrFail();
        $sub->update([
            'trial_ends_at' => CarbonImmutable::now()->subDay(),
            'meta' => ['next_charge_outcome' => 'failure'],
        ]);

        $this->artisan('subscriptions:process')->assertSuccessful();

        $sub->refresh();
        $this->assertSame(SubscriptionStatus::PastDue, $sub->status);
        $this->assertNotNull($sub->grace_period_ends_at);
        $this->assertTrue($sub->hasAccess());
    }

    public function test_grace_expired_cancels(): void
    {
        $user = User::factory()->create();
        $price = $this->makePlanWithPrice(0);

        $this->withHeaders($this->bearerHeaders($user))->postJson('/api/v1/subscriptions', [
            'plan_price_id' => $price->id,
        ])->assertCreated();

        $sub = Subscription::query()->where('user_id', $user->id)->firstOrFail();
        $sub->update([
            'status' => SubscriptionStatus::PastDue,
            'grace_period_ends_at' => CarbonImmutable::now()->subHour(),
        ]);

        $this->artisan('subscriptions:process')->assertSuccessful();

        $sub->refresh();
        $this->assertSame(SubscriptionStatus::Canceled, $sub->status);
        $this->assertFalse($sub->hasAccess());
    }

    public function test_renewal_extends_period_when_charge_succeeds(): void
    {
        $user = User::factory()->create();
        $price = $this->makePlanWithPrice(0);

        $this->withHeaders($this->bearerHeaders($user))->postJson('/api/v1/subscriptions', [
            'plan_price_id' => $price->id,
        ])->assertCreated();

        $sub = Subscription::query()->where('user_id', $user->id)->firstOrFail();
        $sub->update(['ends_at' => CarbonImmutable::now()->subDay()]);

        $this->artisan('subscriptions:process')->assertSuccessful();

        $sub->refresh();
        $this->assertSame(SubscriptionStatus::Active, $sub->status);
        $this->assertTrue($sub->ends_at->isFuture());
    }

    public function test_cannot_view_other_users_subscription(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $price = $this->makePlanWithPrice(0);

        $this->withHeaders($this->bearerHeaders($owner))->postJson('/api/v1/subscriptions', [
            'plan_price_id' => $price->id,
        ])->assertCreated();

        $sub = Subscription::query()->where('user_id', $owner->id)->firstOrFail();

        $this->withHeaders($this->bearerHeaders($other))
            ->getJson('/api/v1/subscriptions/'.$sub->id)
            ->assertForbidden();
    }
}
