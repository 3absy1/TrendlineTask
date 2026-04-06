<?php

namespace App\Http\Requests;

use App\Enums\BillingCycle;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePlanPriceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('currency')) {
            $this->merge(['currency' => strtoupper((string) $this->input('currency'))]);
        }
    }

    public function rules(): array
    {
        $planId = $this->route('plan')->id;

        return [
            'billing_cycle' => [
                'required',
                Rule::enum(BillingCycle::class),
                Rule::unique('plan_prices', 'billing_cycle')->where(
                    fn ($q) => $q
                        ->where('subscription_plan_id', $planId)
                        ->where('currency', (string) $this->input('currency', ''))
                ),
            ],
            'currency' => ['required', 'string', 'size:3', 'regex:/^[A-Z]{3}$/'],
            'amount' => ['required', 'numeric', 'min:0.01'],
        ];
    }
}
