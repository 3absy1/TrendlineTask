<?php

namespace Database\Seeders;

use App\Enums\BillingCycle;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        $pro = SubscriptionPlan::query()->create([
            'name' => 'Pro',
            'slug' => 'pro',
            'description' => 'Production workloads, multi-currency.',
            'trial_days' => 14,
            'is_active' => true,
        ]);

        $pro->prices()->createMany([
            [
                'billing_cycle' => BillingCycle::Monthly,
                'currency' => 'AED',
                'amount' => 99.00,
            ],
            [
                'billing_cycle' => BillingCycle::Yearly,
                'currency' => 'AED',
                'amount' => 990.00,
            ],
            [
                'billing_cycle' => BillingCycle::Monthly,
                'currency' => 'USD',
                'amount' => 29.00,
            ],
            [
                'billing_cycle' => BillingCycle::Monthly,
                'currency' => 'EGP',
                'amount' => 499.00,
            ],
        ]);

        $starter = SubscriptionPlan::query()->create([
            'name' => 'Starter',
            'slug' => 'starter',
            'description' => 'No trial; billing starts immediately.',
            'trial_days' => 0,
            'is_active' => true,
        ]);

        $starter->prices()->create([
            'billing_cycle' => BillingCycle::Monthly,
            'currency' => 'AED',
            'amount' => 49.00,
        ]);
    }
}
