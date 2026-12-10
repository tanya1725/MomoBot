<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('plan_key', 32);
            $table->string('razorpay_subscription_id')->unique();
            $table->string('razorpay_plan_id');
            $table->unsignedBigInteger('amount');
            $table->string('currency', 3)->default('INR');
            $table->string('status', 32)->index();
            $table->unsignedInteger('quantity')->default(1);
            $table->unsignedInteger('total_count');
            $table->unsignedInteger('paid_count')->default(0);
            $table->timestamp('current_start')->nullable();
            $table->timestamp('current_end')->nullable();
            $table->timestamp('charge_at')->nullable();
            $table->timestamp('start_at')->nullable();
            $table->timestamp('end_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->text('short_url')->nullable();
            $table->boolean('cancel_at_cycle_end')->default(false);
            $table->json('gateway_payload')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_subscription_id')->nullable()->constrained()->nullOnDelete();
            $table->string('razorpay_payment_id')->unique();
            $table->string('razorpay_invoice_id')->nullable()->index();
            $table->unsignedBigInteger('amount');
            $table->string('currency', 3)->default('INR');
            $table->string('status', 32)->index();
            $table->string('method', 32)->nullable();
            $table->boolean('captured')->default(false);
            $table->unsignedBigInteger('fee')->nullable();
            $table->unsignedBigInteger('tax')->nullable();
            $table->string('email')->nullable();
            $table->string('contact', 32)->nullable();
            $table->json('gateway_payload')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });

        Schema::create('daily_question_usages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('usage_date');
            $table->unsignedInteger('questions')->default(0);
            $table->timestamps();
            $table->unique(['user_id', 'usage_date']);
        });

        Schema::create('razorpay_webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('event_id')->unique();
            $table->string('event_type', 80)->index();
            $table->json('payload');
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('razorpay_webhook_events');
        Schema::dropIfExists('daily_question_usages');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('payment_subscriptions');
    }
};
