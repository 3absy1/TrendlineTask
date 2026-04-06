<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PlanPriceController;
use App\Http\Controllers\Api\SubscriptionController;
use App\Http\Controllers\Api\SubscriptionPlanController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('auth/register', [AuthController::class, 'register']);
    Route::post('auth/login', [AuthController::class, 'login']);

    Route::get('plans', [SubscriptionPlanController::class, 'index']);
    Route::get('plans/{plan}', [SubscriptionPlanController::class, 'show']);

    Route::middleware('auth:api')->group(function () {
        Route::get('auth/profile', [AuthController::class, 'profile']);
        Route::post('auth/logout', [AuthController::class, 'logout']);

        Route::post('plans', [SubscriptionPlanController::class, 'store']);
        Route::put('plans/{plan}', [SubscriptionPlanController::class, 'update']);
        Route::delete('plans/{plan}', [SubscriptionPlanController::class, 'destroy']);
        Route::post('plans/{plan}/prices', [PlanPriceController::class, 'store']);

        Route::get('subscriptions', [SubscriptionController::class, 'index']);
        Route::post('subscriptions', [SubscriptionController::class, 'store']);
        Route::get('subscriptions/{subscription}', [SubscriptionController::class, 'show']);
        Route::post('subscriptions/{subscription}/cancel', [SubscriptionController::class, 'cancel']);
        Route::post('subscriptions/{subscription}/recovery-payment', [SubscriptionController::class, 'recoveryPayment']);
        Route::patch('subscriptions/{subscription}/billing', [SubscriptionController::class, 'updateBilling']);
    });
});
