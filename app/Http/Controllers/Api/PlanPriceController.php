<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePlanPriceRequest;
use App\Http\Resources\PlanPriceResource;
use App\Models\SubscriptionPlan;
use Illuminate\Http\JsonResponse;

class PlanPriceController extends Controller
{
    public function store(StorePlanPriceRequest $request, SubscriptionPlan $plan): JsonResponse
    {
        $price = $plan->prices()->create($request->validated());

        return (new PlanPriceResource($price))
            ->response()
            ->setStatusCode(201);
    }
}
