<?php

namespace App\Http\Controllers;

use App\Models\PaymentSubscription;
use App\Services\SubscriptionStateUpdater;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Razorpay\Api\Errors\SignatureVerificationError;
use Razorpay\Api\Utility;
use Throwable;

class RazorpayWebhookController extends Controller
{
    public function handle(Request $request, SubscriptionStateUpdater $updater): JsonResponse
    {
        $body = $request->getContent();
        $signature = (string) $request->header('X-Razorpay-Signature');
        $eventId = (string) $request->header('X-Razorpay-Event-Id');
        $webhookSecret = config('services.razorpay.webhook_secret');

        if (!$webhookSecret || !$signature || !$eventId) {
            return response()->json(['error' => 'Webhook configuration or signature is missing.'], 400);
        }

        try {
            (new Utility())->verifyWebhookSignature($body, $signature, $webhookSecret);
        } catch (SignatureVerificationError) {
            return response()->json(['error' => 'Invalid webhook signature.'], 400);
        }

        $payload = json_decode($body, true);

        if (!is_array($payload) || empty($payload['event'])) {
            return response()->json(['error' => 'Invalid webhook payload.'], 400);
        }

        try {
            $handled = DB::transaction(function () use ($eventId, $payload, $updater): bool {
                $inserted = DB::table('razorpay_webhook_events')->insertOrIgnore([
                    'event_id' => $eventId,
                    'event_type' => $payload['event'],
                    'payload' => json_encode($payload, JSON_THROW_ON_ERROR),
                    'processed_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                if (!$inserted) {
                    return false;
                }

                $subscriptionData = $payload['payload']['subscription']['entity'] ?? null;
                $paymentData = $payload['payload']['payment']['entity'] ?? null;
                $invoiceData = $payload['payload']['invoice']['entity'] ?? null;
                $gatewaySubscriptionId = $subscriptionData['id'] ?? $paymentData['subscription_id'] ?? null;

                if ($gatewaySubscriptionId) {
                    $subscription = PaymentSubscription::query()
                        ->where('razorpay_subscription_id', $gatewaySubscriptionId)
                        ->first();

                    if ($subscription) {
                        if ($subscriptionData) {
                            $updater->sync($subscription, $subscriptionData);
                        }

                        if ($paymentData) {
                            $updater->savePayment(
                                $subscription,
                                $paymentData,
                                $invoiceData['id'] ?? null
                            );
                        }
                    }
                }

                return true;
            });
        } catch (Throwable $exception) {
            report($exception);

            return response()->json(['error' => 'Webhook processing failed; Razorpay may retry.'], 500);
        }

        return response()->json(['received' => true, 'duplicate' => !$handled]);
    }
}
