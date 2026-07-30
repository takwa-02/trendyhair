<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CompetitionStage extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = [];

    const STATUS_DRAFT = 'draft';
    const STATUS_READY = 'ready';
    const STATUS_ACTIVE = 'active';
    const STATUS_INACTIVE = 'inactive';

    protected $casts = [
        'question_time' => 'integer',
        'prize' => 'decimal:3',
        'sort_by' => 'integer',
        'stage_number_of_questions' => 'integer',
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
    ];

    public function getCreatedAtAttribute($value)
    {
        return \Carbon\Carbon::parse($value)->format('Y-m-d H:i:s');
    }

    public function getUpdatedAtAttribute($value)
    {
        return \Carbon\Carbon::parse($value)->format('Y-m-d H:i:s');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(CompetitionQuestion::class)->orderBy('sort_by');
    }

    public function activeQuestions(): HasMany
    {
        return $this->questions()->where('status', CompetitionQuestion::STATUS_ACTIVE);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(CompetitionAttempt::class);
    }
}

