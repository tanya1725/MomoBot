<?php

namespace Tests\Feature;

use App\Models\DailyQuestionUsage;
use App\Models\Payment;
use App\Models\PaymentSubscription;
use App\Models\User;
use App\Services\QuestionQuota;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PlansAndBillingTest extends TestCase
{
    use RefreshDatabase;

    public function test_private_chat_and_payment_routes_require_a_firebase_login(): void
    {
        $this->postJson('/chatbot', ['message' => 'hello'])->assertUnauthorized();
        $this->postJson('/api/create-subscription', ['plan' => 'advanced'])->assertUnauthorized();
        $this->getJson('/api/account')->assertUnauthorized();
    }

    public function test_verified_firebase_identity_is_used_instead_of_client_supplied_user_data(): void
    {
        $this->fakeFirebaseIdentity();

        $this->postJson('/save-user', [
            'firebase_uid' => 'attacker-chosen-uid',
            'name' => 'Forged name',
            'email' => 'forged@example.com',
        ], ['Authorization' => 'Bearer valid-id-token'])->assertOk();

        $this->assertDatabaseHas('users', [
            'firebase_uid' => 'verified-firebase-uid',
            'name' => 'Verified Momo User',
            'email' => 'verified@example.com',
        ]);
        $this->assertDatabaseMissing('users', ['firebase_uid' => 'attacker-chosen-uid']);
    }

    public function test_expired_firebase_token_is_rejected(): void
    {
        config(['services.firebase.web_api_key' => 'test-web-api-key']);
        Http::fake([
            '*identitytoolkit.googleapis.com/*' => Http::response(['error' => ['message' => 'INVALID_ID_TOKEN']], 400),
        ]);

        $this->getJson('/api/account', ['Authorization' => 'Bearer expired-id-token'])
            ->assertUnauthorized()
            ->assertJson(['error' => 'Your login has expired. Please sign in again.']);
    }

    public function test_basic_user_is_stopped_at_ten_questions_per_day(): void
    {
        $this->fakeFirebaseIdentity();
        $user = User::create([
            'firebase_uid' => 'verified-firebase-uid',
            'name' => 'Verified Momo User',
            'email' => 'verified@example.com',
        ]);
        DailyQuestionUsage::create([
            'user_id' => $user->id,
            'usage_date' => now()->toDateString(),
            'questions' => 10,
        ]);

        $response = $this->postJson('/chatbot', ['message' => 'A question'], [
            'Authorization' => 'Bearer valid-id-token',
        ]);
        $this->assertSame(429, $response->status(), $response->getContent());
        $response->assertJson([
            'limit' => 10,
            'used' => 10,
            'plan' => 'basic',
        ]);

        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'generativelanguage.googleapis.com'));
    }

    public function test_advanced_plan_is_limited_to_fifty_questions_per_day(): void
    {
        $user = User::create([
            'firebase_uid' => 'advanced-user',
            'name' => 'Advanced User',
            'plan' => 'advanced',
        ]);
        DailyQuestionUsage::create([
            'user_id' => $user->id,
            'usage_date' => now()->toDateString(),
            'questions' => 50,
        ]);

        $usage = app(QuestionQuota::class)->consume($user);

        $this->assertFalse($usage['allowed']);
        $this->assertSame(50, $usage['limit']);
        $this->assertSame(50, $usage['used']);
    }

    public function test_enterprise_plan_has_no_daily_question_limit(): void
    {
        $user = User::create([
            'firebase_uid' => 'enterprise-user',
            'name' => 'Enterprise User',
            'plan' => 'enterprise',
        ]);
        DailyQuestionUsage::create([
            'user_id' => $user->id,
            'usage_date' => now()->toDateString(),
            'questions' => 500,
        ]);

        $usage = app(QuestionQuota::class)->consume($user);

        $this->assertTrue($usage['allowed']);
        $this->assertNull($usage['limit']);
        $this->assertSame(501, $usage['used']);
    }

    public function test_subscription_plan_cannot_be_started_until_razorpay_plan_ids_are_configured(): void
    {
        $this->fakeFirebaseIdentity();
        config([
            'services.razorpay.key' => 'rzp_test_key',
            'services.razorpay.secret' => 'test-secret',
            'services.razorpay.plans.advanced' => null,
        ]);

        $this->postJson('/api/create-subscription', ['plan' => 'advanced'], [
            'Authorization' => 'Bearer valid-id-token',
        ])->assertStatus(503)
            ->assertJson(['error' => 'Razorpay subscriptions are not configured. Contact the site administrator.']);
    }

    public function test_user_can_resume_checkout_for_an_existing_created_subscription(): void
    {
        $this->fakeFirebaseIdentity();
        $user = User::create([
            'firebase_uid' => 'verified-firebase-uid',
            'name' => 'Verified Momo User',
        ]);
        PaymentSubscription::create([
            'user_id' => $user->id,
            'plan_key' => 'advanced',
            'razorpay_subscription_id' => 'sub_created_123',
            'razorpay_plan_id' => 'plan_advanced_123',
            'amount' => 4900,
            'currency' => 'INR',
            'status' => 'created',
            'total_count' => 5,
        ]);
        config([
            'services.razorpay.key' => 'rzp_test_key',
            'services.razorpay.secret' => 'test-secret',
            'services.razorpay.plans.advanced' => 'plan_advanced_123',
        ]);

        $this->postJson('/api/create-subscription', ['plan' => 'advanced'], [
            'Authorization' => 'Bearer valid-id-token',
        ])->assertOk()->assertJson([
            'subscription_id' => 'sub_created_123',
            'plan' => 'advanced',
            'amount' => 4900,
        ]);
    }

    public function test_user_must_cancel_created_subscription_with_old_duration_before_restarting_checkout(): void
    {
        $this->fakeFirebaseIdentity();
        $user = User::create([
            'firebase_uid' => 'verified-firebase-uid',
            'name' => 'Verified Momo User',
        ]);
        PaymentSubscription::create([
            'user_id' => $user->id,
            'plan_key' => 'advanced',
            'razorpay_subscription_id' => 'sub_old_duration_123',
            'razorpay_plan_id' => 'plan_advanced_123',
            'amount' => 4900,
            'currency' => 'INR',
            'status' => 'created',
            'total_count' => 100,
        ]);
        config([
            'services.razorpay.key' => 'rzp_test_key',
            'services.razorpay.secret' => 'test-secret',
            'services.razorpay.plans.advanced' => 'plan_advanced_123',
        ]);

        $this->postJson('/api/create-subscription', ['plan' => 'advanced'], [
            'Authorization' => 'Bearer valid-id-token',
        ])->assertConflict()->assertJson([
            'error' => 'Your pending checkout uses an outdated plan configuration. Cancel it before starting a new checkout.',
        ]);
    }

    public function test_invalid_subscription_signature_does_not_confirm_or_store_a_payment(): void
    {
        $this->fakeFirebaseIdentity();
        $user = User::create([
            'firebase_uid' => 'verified-firebase-uid',
            'name' => 'Verified Momo User',
        ]);
        PaymentSubscription::create([
            'user_id' => $user->id,
            'plan_key' => 'advanced',
            'razorpay_subscription_id' => 'sub_test_123',
            'razorpay_plan_id' => 'plan_test_123',
            'amount' => 4900,
            'currency' => 'INR',
            'status' => 'created',
            'total_count' => 5,
        ]);
        config([
            'services.razorpay.key' => 'rzp_test_key',
            'services.razorpay.secret' => 'test-secret',
        ]);

        $this->postJson('/api/verify-subscription', [
            'razorpay_payment_id' => 'pay_test_123',
            'razorpay_subscription_id' => 'sub_test_123',
            'razorpay_signature' => 'invalid-signature',
        ], ['Authorization' => 'Bearer valid-id-token'])
            ->assertBadRequest()
            ->assertJson(['error' => 'Payment signature verification failed.']);

        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseHas('payment_subscriptions', [
            'razorpay_subscription_id' => 'sub_test_123',
            'status' => 'created',
        ]);
    }

    public function test_signed_subscription_webhook_saves_payment_details_and_activates_plan(): void
    {
        $user = User::create([
            'firebase_uid' => 'firebase-billing-user',
            'name' => 'Billing User',
        ]);
        PaymentSubscription::create([
            'user_id' => $user->id,
            'plan_key' => 'advanced',
            'razorpay_subscription_id' => 'sub_test_123',
            'razorpay_plan_id' => 'plan_test_123',
            'amount' => 4900,
            'currency' => 'INR',
            'status' => 'created',
            'total_count' => 5,
        ]);
        config(['services.razorpay.webhook_secret' => 'test-webhook-secret']);

        $payload = [
            'event' => 'subscription.charged',
            'payload' => [
                'subscription' => ['entity' => [
                    'id' => 'sub_test_123',
                    'status' => 'active',
                    'paid_count' => 1,
                    'total_count' => 5,
                    'current_start' => now()->timestamp,
                    'current_end' => now()->addYear()->timestamp,
                ]],
                'payment' => ['entity' => [
                    'id' => 'pay_test_123',
                    'subscription_id' => 'sub_test_123',
                    'amount' => 4900,
                    'currency' => 'INR',
                    'status' => 'captured',
                    'method' => 'card',
                    'captured' => true,
                    'fee' => 120,
                    'tax' => 18,
                    'email' => 'billing@example.com',
                    'contact' => '+919999999999',
                ]],
                'invoice' => ['entity' => ['id' => 'inv_test_123']],
            ],
        ];
        $body = json_encode($payload, JSON_THROW_ON_ERROR);

        $response = $this->call('POST', '/api/razorpay/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_RAZORPAY_SIGNATURE' => hash_hmac('sha256', $body, 'test-webhook-secret'),
            'HTTP_X_RAZORPAY_EVENT_ID' => 'evt_test_123',
        ], $body);

        $response->assertOk()->assertJson(['received' => true, 'duplicate' => false]);
        $this->assertDatabaseHas('payments', [
            'user_id' => $user->id,
            'razorpay_payment_id' => 'pay_test_123',
            'razorpay_invoice_id' => 'inv_test_123',
            'amount' => 4900,
            'status' => 'captured',
            'method' => 'card',
            'captured' => true,
            'email' => 'billing@example.com',
        ]);
        $this->assertDatabaseHas('users', ['id' => $user->id, 'plan' => 'advanced']);
        $this->assertDatabaseHas('razorpay_webhook_events', ['event_id' => 'evt_test_123']);
        $payment = Payment::query()->where('razorpay_payment_id', 'pay_test_123')->firstOrFail();
        $this->assertSame('+919999999999', $payment->gateway_payload['contact']);

        $duplicateResponse = $this->call('POST', '/api/razorpay/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_RAZORPAY_SIGNATURE' => hash_hmac('sha256', $body, 'test-webhook-secret'),
            'HTTP_X_RAZORPAY_EVENT_ID' => 'evt_test_123',
        ], $body);
        $duplicateResponse->assertOk()->assertJson(['received' => true, 'duplicate' => true]);
        $this->assertDatabaseCount('payments', 1);
    }

    public function test_chat_sidebar_links_to_a_separate_pricing_page_with_all_plans(): void
    {
        $this->get('/chat')
            ->assertOk()
            ->assertSee('Pricing')
            ->assertSee('/pricing')
            ->assertDontSee('₹49/month');

        $this->get('/pricing')
            ->assertOk()
            ->assertSee('Basic')
            ->assertSee('10 questions per day')
            ->assertSee('Advanced')
            ->assertSee('₹49')
            ->assertSee('Renews yearly for up to 5 years')
            ->assertSee('Re-authorize after 5 years to continue')
            ->assertSee('50 questions per day')
            ->assertSee('Enterprise')
            ->assertSee('₹199')
            ->assertSee('Unlimited questions per day');
    }

    private function fakeFirebaseIdentity(): void
    {
        config(['services.firebase.web_api_key' => 'test-web-api-key']);
        Http::fake([
            '*identitytoolkit.googleapis.com/*' => Http::response([
                'users' => [[
                    'localId' => 'verified-firebase-uid',
                    'displayName' => 'Verified Momo User',
                    'email' => 'verified@example.com',
                    'photoUrl' => 'https://example.test/avatar.png',
                ]],
            ], 200),
        ]);
    }
}
