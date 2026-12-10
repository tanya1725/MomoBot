<?php

namespace App\Services;

use App\Models\DailyQuestionUsage;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class QuestionQuota
{
    public function consume(User $user): array
    {
        return DB::transaction(function () use ($user): array {
            User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            $usage = DailyQuestionUsage::query()->firstOrCreate([
                'user_id' => $user->id,
                'usage_date' => now()->toDateString(),
            ], ['questions' => 0]);

            $usage = DailyQuestionUsage::query()
                ->whereKey($usage->id)
                ->lockForUpdate()
                ->firstOrFail();

            $plan = $user->effectivePlan();
            $limit = config("plans.{$plan}.daily_limit");

            if ($limit !== null && $usage->questions >= $limit) {
                return [
                    'allowed' => false,
                    'plan' => $plan,
                    'limit' => $limit,
                    'used' => $usage->questions,
                ];
            }

            $questionsUsed = $usage->questions + 1;
            $usage->update(['questions' => $questionsUsed]);

            return [
                'allowed' => true,
                'plan' => $plan,
                'limit' => $limit,
                'used' => $questionsUsed,
            ];
        });
    }

    public function today(User $user): int
    {
        return (int) DailyQuestionUsage::query()
            ->where('user_id', $user->id)
            ->whereDate('usage_date', now()->toDateString())
            ->value('questions');
    }
}
