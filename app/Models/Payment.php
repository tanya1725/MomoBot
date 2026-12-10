<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $fillable = [
        'user_id',
        'payment_subscription_id',
        'razorpay_payment_id',
        'razorpay_invoice_id',
        'amount',
        'currency',
        'status',
        'method',
        'captured',
        'fee',
        'tax',
        'email',
        'contact',
        'gateway_payload',
    ];

    protected function casts(): array
    {
        return [
            'captured' => 'boolean',
            'gateway_payload' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(PaymentSubscription::class, 'payment_subscription_id');
    }
}
