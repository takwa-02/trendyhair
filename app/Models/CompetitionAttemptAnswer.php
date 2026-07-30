<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompetitionAttemptAnswer extends Model
{
    protected $guarded = [];

    protected $casts = [
        'is_correct' => 'boolean',
        'time_spent_seconds' => 'integer',
    ];

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(CompetitionAttempt::class, 'competition_attempt_id');
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(CompetitionQuestion::class, 'competition_question_id');
    }

    public function selectedAnswer(): BelongsTo
    {
        return $this->belongsTo(CompetitionAnswer::class, 'competition_answer_id');
    }
}
