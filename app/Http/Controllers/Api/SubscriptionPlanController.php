<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSubscriptionPlanRequest;
use App\Http\Requests\UpdateSubscriptionPlanRequest;
use App\Http\Resources\SubscriptionPlanResource;
use App\Models\SubscriptionPlan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class SubscriptionPlanController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = SubscriptionPlan::query()->with('prices')->orderBy('name');

        if ($request->boolean('active_only', false)) {
            $query->where('is_active', true);
        }

        return SubscriptionPlanResource::collection($query->get());
    }

    public function store(StoreSubscriptionPlanRequest $request): JsonResponse
    {
        $plan = SubscriptionPlan::create($request->validated());

        return (new SubscriptionPlanResource($plan->load('prices')))
            ->response()
            ->setStatusCode(201);
    }

    public function show(SubscriptionPlan $plan): SubscriptionPlanResource
    {
        return new SubscriptionPlanResource($plan->load('prices'));
    }

    public function update(UpdateSubscriptionPlanRequest $request, SubscriptionPlan $plan): SubscriptionPlanResource
    {
        $plan->update($request->validated());

        return new SubscriptionPlanResource($plan->fresh()->load('prices'));
    }

    public function destroy(SubscriptionPlan $plan): JsonResponse
    {
        $plan->delete();

        return response()->json(null, 204);
    }
}
