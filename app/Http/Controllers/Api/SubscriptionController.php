<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SubscribeRequest;
use App\Http\Requests\UpdateSubscriptionBillingRequest;
use App\Http\Resources\SubscriptionResource;
use App\Models\PlanPrice;
use App\Models\Subscription;
use App\Services\SubscriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class SubscriptionController extends Controller
{
    public function __construct(
        private readonly SubscriptionService $subscriptions,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Subscription::query()
            ->where('user_id', $request->user()->id)
            ->with(['plan', 'charges' => fn ($q) => $q->latest()->limit(20)])
            ->orderByDesc('id');

        return SubscriptionResource::collection($query->paginate(25));
    }

    public function show(Request $request, Subscription $subscription): SubscriptionResource
    {
        $this->authorize('view', $subscription);

        $subscription->load(['plan', 'charges' => fn ($q) => $q->latest()->limit(50)]);

        return new SubscriptionResource($subscription);
    }

    public function store(SubscribeRequest $request): JsonResponse
    {
        $price = PlanPrice::query()->with('plan')->findOrFail($request->integer('plan_price_id'));
        $user = $request->user();

        $subscription = $this->subscriptions->subscribe($user, $price);

        return (new SubscriptionResource($subscription->load(['plan'])))
            ->response()
            ->setStatusCode(201);
    }

    public function cancel(Request $request, Subscription $subscription): SubscriptionResource
    {
        $this->authorize('update', $subscription);

        $this->subscriptions->cancel($subscription);

        return new SubscriptionResource($subscription->fresh()->load(['plan', 'charges' => fn ($q) => $q->latest()->limit(20)]));
    }

    public function recoveryPayment(Request $request, Subscription $subscription): JsonResponse
    {
        $this->authorize('update', $subscription);

        $ok = $this->subscriptions->attemptRecoveryPayment($subscription);

        return response()->json([
            'payment_accepted' => $ok,
            'subscription' => new SubscriptionResource(
                $subscription->fresh()->load(['plan', 'charges' => fn ($q) => $q->latest()->limit(20)])
            ),
        ]);
    }

    public function updateBilling(UpdateSubscriptionBillingRequest $request, Subscription $subscription): SubscriptionResource
    {
        $this->authorize('update', $subscription);

        $meta = $subscription->meta ?? [];
        if ($request->filled('next_charge_outcome')) {
            $meta['next_charge_outcome'] = $request->input('next_charge_outcome');
        } else {
            unset($meta['next_charge_outcome']);
        }
        $subscription->update(['meta' => $meta]);

        return new SubscriptionResource($subscription->fresh()->load(['plan']));
    }
}
