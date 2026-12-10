<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentSubscription extends Model
{
    protected $fillable = [
        'user_id',
        'plan_key',
        'razorpay_subscription_id',
        'razorpay_plan_id',
        'amount',
        'currency',
        'status',
        'quantity',
        'total_count',
        'paid_count',
        'current_start',
        'current_end',
        'charge_at',
        'start_at',
        'end_at',
        'ended_at',
        'short_url',
        'cancel_at_cycle_end',
        'gateway_payload',
    ];

    protected function casts(): array
    {
        return [
            'gateway_payload' => 'array',
            'cancel_at_cycle_end' => 'boolean',
            'current_start' => 'datetime',
            'current_end' => 'datetime',
            'charge_at' => 'datetime',
            'start_at' => 'datetime',
            'end_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
