<?php

namespace App\Http\Controllers;

use App\Services\QuestionQuota;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    public function show(Request $request, QuestionQuota $questionQuota): JsonResponse
    {
        $user = $request->user();
        $plan = $user->effectivePlan();
        $limit = config("plans.{$plan}.daily_limit");

        return response()->json([
            'plan' => $plan,
            'plan_name' => config("plans.{$plan}.name"),
            'plan_expires_at' => $user->plan_expires_at,
            'daily_limit' => $limit,
            'questions_used_today' => $questionQuota->today($user),
            'payments' => $user->payments()
                ->latest()
                ->limit(20)
                ->get([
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
                    'created_at',
                ]),
            'subscription' => $user->subscriptions()
                ->latest()
                ->first([
                    'plan_key',
                    'razorpay_subscription_id',
                    'status',
                    'amount',
                    'currency',
                    'current_end',
                    'short_url',
                    'cancel_at_cycle_end',
                ]),
        ]);
    }
}
