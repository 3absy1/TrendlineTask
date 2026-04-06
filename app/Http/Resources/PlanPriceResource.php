<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\PlanPrice */
class PlanPriceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'billing_cycle' => $this->billing_cycle->value,
            'currency' => $this->currency,
            'amount' => $this->amount,
        ];
    }
}
