<?php

namespace App\Models;

use App\Enums\ChargeStatus;
use App\Enums\ChargeType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubscriptionCharge extends Model
{
    protected $fillable = [
        'subscription_id',
        'type',
        'status',
        'amount',
        'currency',
        'gateway_reference',
        'failure_reason',
        'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => ChargeType::class,
            'status' => ChargeStatus::class,
            'amount' => 'decimal:2',
            'processed_at' => 'datetime',
        ];
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }
}
