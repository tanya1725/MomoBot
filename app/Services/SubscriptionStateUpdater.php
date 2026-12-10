<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\PaymentSubscription;
use Carbon\Carbon;

class SubscriptionStateUpdater
{
    public function sync(PaymentSubscription $subscription, array $gatewayData): void
    {
        $fields = [
            'status' => $gatewayData['status'] ?? $subscription->status,
            'paid_count' => $gatewayData['paid_count'] ?? $subscription->paid_count,
            'total_count' => $gatewayData['total_count'] ?? $subscription->total_count,
            'quantity' => $gatewayData['quantity'] ?? $subscription->quantity,
            'short_url' => $gatewayData['short_url'] ?? $subscription->short_url,
            'gateway_payload' => $gatewayData,
        ];

        foreach (['current_start', 'current_end', 'charge_at', 'start_at', 'end_at', 'ended_at'] as $timestamp) {
            if (array_key_exists($timestamp, $gatewayData)) {
                $fields[$timestamp] = $gatewayData[$timestamp]
                    ? Carbon::createFromTimestamp((int) $gatewayData[$timestamp])
                    : null;
            }
        }

        $subscription->update($fields);

        if ($subscription->status === 'active' && $subscription->current_end) {
            $subscription->user->update([
                'plan' => $subscription->plan_key,
                'plan_expires_at' => $subscription->current_end,
            ]);
        }
    }

    public function savePayment(
        PaymentSubscription $subscription,
        array $payment,
        ?string $invoiceId = null
    ): ?Payment {
        if (empty($payment['id'])) {
            return null;
        }

        return Payment::updateOrCreate(
            ['razorpay_payment_id' => $payment['id']],
            [
                'user_id' => $subscription->user_id,
                'payment_subscription_id' => $subscription->id,
                'razorpay_invoice_id' => $invoiceId ?? ($payment['invoice_id'] ?? null),
                'amount' => (int) ($payment['amount'] ?? 0),
                'currency' => $payment['currency'] ?? $subscription->currency,
                'status' => $payment['status'] ?? 'unknown',
                'method' => $payment['method'] ?? null,
                'captured' => (bool) ($payment['captured'] ?? false),
                'fee' => $payment['fee'] ?? null,
                'tax' => $payment['tax'] ?? null,
                'email' => $payment['email'] ?? null,
                'contact' => $payment['contact'] ?? null,
                'gateway_payload' => $payment,
            ]
        );
    }
}
