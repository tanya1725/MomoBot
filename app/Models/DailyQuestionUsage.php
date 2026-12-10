<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyQuestionUsage extends Model
{
    protected $fillable = ['user_id', 'usage_date', 'questions'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
