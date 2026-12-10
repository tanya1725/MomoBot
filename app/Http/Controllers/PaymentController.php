<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class PaymentController extends Controller
{
    public function createOrder(Request $request)
    {
        $validated = $request->validate([
            'amount' => ['required', 'integer', 'min:100'],
        ]);

        $key = config('services.razorpay.key');
        $secret = config('services.razorpay.secret');

        if (!$key || !$secret) {
            Log::error('Razorpay credentials are not configured.');

            return response()->json([
                'message' => 'Payment gateway is not configured.',
            ], 500);
        }

        try {
            $response = Http::timeout(20)
                ->withBasicAuth($key, $secret)
                ->acceptJson()
                ->post('https://api.razorpay.com/v1/orders', [
                    'amount' => (int) $validated['amount'],
                    'currency' => 'INR',
                    'receipt' => 'momobot_' . bin2hex(random_bytes(8)),
                ]);

            if ($response->status() === 401) {
                Log::warning('Razorpay rejected the configured API credentials.');

                return response()->json([
                    'message' => 'Payment gateway authentication failed.',
                ], 401);
            }

            if (!$response->successful()) {
                Log::error('Razorpay order creation failed.', [
                    'status' => $response->status(),
                ]);

                return response()->json([
                    'message' => 'Unable to create payment order.',
                ], 500);
            }

            $order = $response->json();

            return response()->json([
                'order_id' => $order['id'],
                'amount' => $order['amount'],
                'currency' => $order['currency'],
                'key' => $key,
            ]);
        } catch (Throwable $exception) {
            Log::error('Razorpay order request encountered an exception.', [
                'exception' => get_class($exception),
            ]);

            return response()->json([
                'message' => 'Unable to create payment order.',
            ], 500);
        }
    }

    public function verifyPayment(Request $request)
    {
        $orderId = $request->input('razorpay_order_id');
        $paymentId = $request->input('razorpay_payment_id');
        $signature = $request->input('razorpay_signature');

        if (
            !is_string($orderId) || trim($orderId) === '' ||
            !is_string($paymentId) || trim($paymentId) === '' ||
            !is_string($signature) || trim($signature) === ''
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Payment verification fields are required.',
            ], 400);
        }

        $secret = config('services.razorpay.secret');

        if (!$secret) {
            Log::error('Razorpay secret is not configured for payment verification.');

            return response()->json([
                'success' => false,
                'message' => 'Payment gateway is not configured.',
            ], 500);
        }

        try {
            $expectedSignature = hash_hmac(
                'sha256',
                trim($orderId) . '|' . trim($paymentId),
                $secret
            );

            if (!hash_equals($expectedSignature, trim($signature))) {
                Log::warning('Razorpay payment signature verification failed.', [
                    'order_id' => $orderId,
                    'payment_id' => $paymentId,
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Payment signature verification failed.',
                ], 400);
            }

            return response()->json([
                'success' => true,
                'message' => 'Payment signature verified successfully.',
            ]);
        } catch (Throwable $exception) {
            Log::error('Razorpay payment verification encountered an exception.', [
                'exception' => get_class($exception),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Unable to verify payment.',
            ], 500);
        }
    }
}
