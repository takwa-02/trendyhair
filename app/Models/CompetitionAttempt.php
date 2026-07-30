<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CompetitionAttempt extends Model
{
    protected $guarded = [];

    const STATUS_IN_PROGRESS = 'in_progress';
    const STATUS_COMPLETED = 'completed';
    const STATUS_FAILED = 'failed';

    protected $casts = [
        'correct_answers' => 'integer',
        'total_questions' => 'integer',
        'prize_earned' => 'decimal:3',
        'wallet_credited' => 'boolean',
        'selected_question_ids' => 'array',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function stage(): BelongsTo
    {
        return $this->belongsTo(CompetitionStage::class, 'competition_stage_id');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(CompetitionAttemptAnswer::class);
    }
}
