<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RazorpayPaymentTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.razorpay.key' => 'rzp_test_example',
            'services.razorpay.secret' => 'test_secret',
        ]);
    }

    public function test_create_order_returns_gateway_order_details(): void
    {
        Http::fake([
            'api.razorpay.com/v1/orders' => Http::response([
                'id' => 'order_test123',
                'amount' => 1000,
                'currency' => 'INR',
            ], 200),
        ]);

        $this->postJson('/api/create-order', ['amount' => 1000])
            ->assertOk()
            ->assertJson([
                'order_id' => 'order_test123',
                'amount' => 1000,
                'currency' => 'INR',
                'key' => 'rzp_test_example',
            ]);

        Http::assertSent(fn ($request) =>
            $request->url() === 'https://api.razorpay.com/v1/orders'
            && $request['amount'] === 1000
            && $request['currency'] === 'INR'
        );
    }

    public function test_create_order_rejects_amount_below_one_rupee(): void
    {
        $this->postJson('/api/create-order', ['amount' => 99])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('amount');
    }

    public function test_verify_payment_accepts_valid_signature(): void
    {
        $orderId = 'order_test123';
        $paymentId = 'pay_test123';
        $signature = hash_hmac('sha256', $orderId . '|' . $paymentId, 'test_secret');

        $this->postJson('/api/verify-payment', [
            'razorpay_order_id' => $orderId,
            'razorpay_payment_id' => $paymentId,
            'razorpay_signature' => $signature,
        ])->assertOk()
            ->assertJson(['success' => true]);
    }

    public function test_verify_payment_rejects_invalid_signature(): void
    {
        $this->postJson('/api/verify-payment', [
            'razorpay_order_id' => 'order_test123',
            'razorpay_payment_id' => 'pay_test123',
            'razorpay_signature' => 'invalid-signature',
        ])->assertBadRequest()
            ->assertJson(['success' => false]);
    }

    public function test_verify_payment_requires_all_fields(): void
    {
        $this->postJson('/api/verify-payment', [])
            ->assertBadRequest()
            ->assertJson(['success' => false]);
    }
}
