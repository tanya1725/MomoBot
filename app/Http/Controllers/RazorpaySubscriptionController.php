<?php

namespace App\Http\Controllers;

use App\Models\PaymentSubscription;
use App\Services\SubscriptionStateUpdater;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Razorpay\Api\Api;
use Razorpay\Api\Errors\Error as RazorpayError;
use Razorpay\Api\Errors\SignatureVerificationError;
use Throwable;

class RazorpaySubscriptionController extends Controller
{
    public function create(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'plan' => ['required', 'in:advanced,enterprise'],
        ]);

        if ($validator->fails()) {
            return response()->json(['error' => 'Choose a valid paid plan.'], 400);
        }

        $planKey = $validator->validated()['plan'];
        $planConfig = config("plans.{$planKey}");
        $razorpayPlanId = config("services.razorpay.plans.{$planKey}");

        if (!$this->credentialsConfigured() || !$razorpayPlanId) {
            return response()->json([
                'error' => 'Razorpay subscriptions are not configured. Contact the site administrator.',
            ], 503);
        }

        $user = $request->user();
        $razorpayOperation = 'fetch_plan';

        try {
            $localSubscription = DB::transaction(function () use ($user, $planKey, $planConfig, $razorpayPlanId, &$razorpayOperation): PaymentSubscription {
                $lockedUser = $user->newQuery()->whereKey($user->id)->lockForUpdate()->firstOrFail();
                $openSubscription = $lockedUser->subscriptions()
                    ->whereIn('status', ['created', 'authenticated', 'active', 'pending', 'halted', 'paused'])
                    ->where(function ($query): void {
                        $query->whereNull('current_end')->orWhere('current_end', '>', now());
                    })
                    ->latest()
                    ->first();

                if ($openSubscription && $openSubscription->status === 'created' && $openSubscription->plan_key === $planKey) {
                    if (
                        (int) $openSubscription->total_count !== (int) $planConfig['subscription_cycles']
                        || $openSubscription->razorpay_plan_id !== $razorpayPlanId
                    ) {
                        abort(409, 'Your pending checkout uses an outdated plan configuration. Cancel it before starting a new checkout.');
                    }

                    return $openSubscription;
                }

                if ($openSubscription) {
                    abort(409, 'You already have a pending or active paid subscription.');
                }

                $api = $this->api();
                $gatewayPlan = $api->plan->fetch($razorpayPlanId)->toArray();
                $item = $gatewayPlan['item'] ?? [];

                if (
                    (int) ($item['amount'] ?? 0) !== $planConfig['amount']
                    || ($item['currency'] ?? null) !== $planConfig['currency']
                    || ($gatewayPlan['period'] ?? null) !== $planConfig['razorpay_period']
                    || (int) ($gatewayPlan['interval'] ?? 0) !== $planConfig['razorpay_interval']
                ) {
                    abort(503, 'The Razorpay plan does not match the configured price and billing period.');
                }

                $razorpayOperation = 'create_subscription';
                $gatewaySubscription = $api->subscription->create([
                    'plan_id' => $razorpayPlanId,
                    'total_count' => $planConfig['subscription_cycles'],
                    'quantity' => 1,
                    'customer_notify' => true,
                    'notes' => [
                        'user_id' => (string) $lockedUser->id,
                        'plan_key' => $planKey,
                    ],
                ])->toArray();

                return PaymentSubscription::create([
                    'user_id' => $lockedUser->id,
                    'plan_key' => $planKey,
                    'razorpay_subscription_id' => $gatewaySubscription['id'],
                    'razorpay_plan_id' => $razorpayPlanId,
                    'amount' => $planConfig['amount'],
                    'currency' => $planConfig['currency'],
                    'status' => $gatewaySubscription['status'],
                    'quantity' => $gatewaySubscription['quantity'] ?? 1,
                    'total_count' => $gatewaySubscription['total_count'] ?? $planConfig['subscription_cycles'],
                    'paid_count' => $gatewaySubscription['paid_count'] ?? 0,
                    'short_url' => $gatewaySubscription['short_url'] ?? null,
                    'gateway_payload' => $gatewaySubscription,
                ]);
            });

            return response()->json([
                'key_id' => config('services.razorpay.key'),
                'subscription_id' => $localSubscription->razorpay_subscription_id,
                'plan' => $planKey,
                'amount' => $localSubscription->amount,
                'currency' => $localSubscription->currency,
                'name' => config("plans.{$planKey}.name"),
                'description' => config("plans.{$planKey}.billing") . ' subscription',
                'email' => $user->email,
            ]);
        } catch (RazorpayError $exception) {
            if ($exception->getHttpStatusCode() === 401) {
                return response()->json(['error' => 'Razorpay authentication failed.'], 401);
            }

            Log::error('Razorpay subscription creation failed.', [
                'operation' => $razorpayOperation,
                'http_status' => $exception->getHttpStatusCode(),
                'error_code' => $exception->getCode(),
                'error_message' => $exception->getMessage(),
            ]);

            if ($exception->getHttpStatusCode() === 400) {
                return response()->json([
                    'error' => 'Razorpay rejected the subscription configuration. Check the plan ID, account mode, and whether Subscriptions are enabled.',
                ], 503);
            }

            return response()->json(['error' => 'Unable to start the subscription checkout.'], 500);
        } catch (Throwable $exception) {
            if (method_exists($exception, 'getStatusCode') && $exception->getStatusCode() === 409) {
                return response()->json(['error' => $exception->getMessage()], 409);
            }

            if (method_exists($exception, 'getStatusCode') && $exception->getStatusCode() === 503) {
                return response()->json(['error' => $exception->getMessage()], 503);
            }

            Log::error('Razorpay subscription creation failed.', ['exception' => $exception]);

            return response()->json(['error' => 'Unable to start the subscription checkout.'], 500);
        }
    }

    public function verify(Request $request, SubscriptionStateUpdater $updater): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'razorpay_payment_id' => ['required', 'string', 'max:255'],
            'razorpay_subscription_id' => ['required', 'string', 'max:255'],
            'razorpay_signature' => ['required', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            return response()->json(['error' => 'Missing or invalid subscription verification fields.'], 400);
        }

        $fields = $validator->validated();
        $subscription = PaymentSubscription::query()
            ->where('user_id', $request->user()->id)
            ->where('razorpay_subscription_id', $fields['razorpay_subscription_id'])
            ->first();

        if (!$subscription) {
            return response()->json(['error' => 'Subscription not found for this account.'], 404);
        }

        if (!$this->credentialsConfigured()) {
            return response()->json(['error' => 'Razorpay is not configured on the server.'], 503);
        }

        try {
            $api = $this->api();
            $api->utility->verifyPaymentSignature([
                'razorpay_payment_id' => $fields['razorpay_payment_id'],
                'razorpay_subscription_id' => $fields['razorpay_subscription_id'],
                'razorpay_signature' => $fields['razorpay_signature'],
            ]);

            $payment = $api->payment->fetch($fields['razorpay_payment_id'])->toArray();

            if (($payment['subscription_id'] ?? null) !== $subscription->razorpay_subscription_id) {
                return response()->json(['error' => 'Payment does not belong to this subscription.'], 400);
            }

            if (!in_array($payment['status'] ?? null, ['authorized', 'captured'], true)) {
                return response()->json(['error' => 'Razorpay has not confirmed this payment.'], 400);
            }

            $gatewaySubscription = $api->subscription->fetch($subscription->razorpay_subscription_id)->toArray();

            DB::transaction(function () use ($subscription, $payment, $gatewaySubscription, $updater): void {
                $updater->savePayment($subscription, $payment);
                $updater->sync($subscription, $gatewaySubscription);
            });

            return response()->json([
                'success' => true,
                'plan_active' => $subscription->fresh()->user->effectivePlan() === $subscription->plan_key,
                'message' => $subscription->fresh()->status === 'active'
                    ? 'Subscription is active.'
                    : 'Payment received. Subscription activation is being confirmed.',
            ]);
        } catch (SignatureVerificationError) {
            return response()->json(['error' => 'Payment signature verification failed.'], 400);
        } catch (RazorpayError $exception) {
            Log::error('Razorpay subscription verification failed.', [
                'http_status' => $exception->getHttpStatusCode(),
                'error_code' => $exception->getCode(),
            ]);

            return response()->json(['error' => 'Unable to confirm the subscription with Razorpay.'], 502);
        } catch (Throwable $exception) {
            Log::error('Razorpay subscription verification failed.', ['exception' => $exception]);

            return response()->json(['error' => 'Unable to verify the subscription payment.'], 500);
        }
    }

    public function cancel(Request $request, SubscriptionStateUpdater $updater): JsonResponse
    {
        $subscription = PaymentSubscription::query()
            ->where('user_id', $request->user()->id)
            ->whereIn('status', ['created', 'authenticated', 'active', 'pending', 'halted', 'paused'])
            ->latest()
            ->first();

        if (!$subscription) {
            return response()->json(['error' => 'No cancellable subscription was found.'], 404);
        }

        try {
            $cancelAtCycleEnd = $subscription->status === 'active'
                && $subscription->current_end
                && $subscription->current_end->isFuture();
            $gatewaySubscription = $this->api()->subscription
                ->fetch($subscription->razorpay_subscription_id)
                ->cancel(['cancel_at_cycle_end' => $cancelAtCycleEnd ? 1 : 0])
                ->toArray();

            $updater->sync($subscription, $gatewaySubscription);
            $subscription->update(['cancel_at_cycle_end' => (bool) $cancelAtCycleEnd]);

            return response()->json([
                'success' => true,
                'status' => $subscription->fresh()->status,
                'current_end' => $subscription->fresh()->current_end,
                'message' => $cancelAtCycleEnd
                    ? 'Auto-renewal is cancelled. Access continues until the current paid period ends.'
                    : 'Subscription cancellation was requested.',
            ]);
        } catch (Throwable $exception) {
            Log::error('Razorpay subscription cancellation failed.', ['exception' => $exception]);

            return response()->json(['error' => 'Unable to cancel the subscription. Please try again.'], 502);
        }
    }

    private function credentialsConfigured(): bool
    {
        return (bool) config('services.razorpay.key')
            && (bool) config('services.razorpay.secret');
    }

    private function api(): Api
    {
        return new Api(config('services.razorpay.key'), config('services.razorpay.secret'));
    }
}
