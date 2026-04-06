<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plan_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_plan_id')->constrained('subscription_plans')->cascadeOnDelete();
            $table->string('billing_cycle', 32);
            $table->string('currency', 3);
            $table->decimal('amount', 15, 2);
            $table->timestamps();

            $table->unique(['subscription_plan_id', 'billing_cycle', 'currency'], 'plan_prices_plan_cycle_currency_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plan_prices');
    }
};
