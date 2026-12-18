<?php

namespace Tests\Feature;

use App\Models\DailyQuestionUsage;
use App\Models\User;
use App\Services\QuestionQuota;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AuthenticationAndQuotaTest extends TestCase
{
    use RefreshDatabase;

    public function test_private_chat_route_requires_a_firebase_login(): void
    {
        $this->postJson('/chatbot', ['message' => 'hello'])->assertUnauthorized();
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

        $this->getJson('/messages/1', ['Authorization' => 'Bearer expired-id-token'])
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

    public function test_razorpay_checkout_and_pricing_routes_are_removed(): void
    {
        $this->get('/chat')
            ->assertOk()
            ->assertDontSee('Pricing')
            ->assertDontSee('/pricing');

        $this->get('/pricing')->assertNotFound();
        $this->postJson('/api/create-subscription')->assertNotFound();
        $this->postJson('/api/verify-subscription')->assertNotFound();
        $this->postJson('/api/cancel-subscription')->assertNotFound();
        $this->postJson('/api/razorpay/webhook')->assertNotFound();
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
