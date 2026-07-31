<?php

namespace App\Repositories\Eloquents;

use App\Http\Resources\CompetitionAttemptResource;
use App\Http\Resources\CompetitionQuestionResource;
use App\Http\Resources\CompetitionStageResource;
use App\Models\CompetitionAnswer;
use App\Models\CompetitionAttempt;
use App\Models\CompetitionAttemptAnswer;
use App\Models\CompetitionQuestion;
use App\Models\CompetitionStage;
use App\Models\User;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CompetitionEloquent
{
    /**
     * Rules the customer app needs to render and gate the game.
     *
     * These were previously hardcoded in the app's constants and persisted to
     * localStorage, so the client enforced cooldowns and a balance cap the
     * server knew nothing about — most visibly `gameBalanceCap`, which locked a
     * player out of the game entirely once their wallet reached 30.
     */
    public function settings(): array
    {
        $questionTime = (int) settingByKey('competition_question_time');

        // Deliberately NOT settingByKey(): that helper returns 0 for a missing
        // key, which here would read as "cap the balance at zero" and lock every
        // player out. Query directly so unset stays distinguishable from 0.
        $capRow = \App\Models\Setting::query()
            ->where('key', 'game_balance_cap')
            ->where('is_active', 1)
            ->value('value');

        return [
            'competition_interval_minutes' => $this->intervalMinutes(),
            'competition_question_time' => $questionTime > 0 ? $questionTime : 20,
            // null means "no cap" — the app must not invent one.
            'game_balance_cap' => is_numeric($capRow) ? (float) $capRow : null,
        ];
    }

    public function stages()
    {
        try {
            $stages = CompetitionStage::query()
                ->where('status', CompetitionStage::STATUS_ACTIVE)
                ->withCount(['activeQuestions'])
                ->orderBy('sort_by')
                ->get();

            return response_api(true, 200, null, [
                'settings' => $this->settings(),
                'stages' => CompetitionStageResource::collection($stages),
            ]);
        } catch (Exception $e) {
            return response_api(false, 500, $e->getMessage(), []);
        }
    }

    public function stageQuestions(int $stageId)
    {
        try {
            $stage = CompetitionStage::query()
                ->where('status', CompetitionStage::STATUS_ACTIVE)
                ->find($stageId);

            if (!$stage) {
                return response_api(false, 404, __('app.competition_stage_not_found'), empObj());
            }

            $questions = $this->questionsForStagePlay($stage);

            return response_api(true, 200, null, [
                'stage' => new CompetitionStageResource($stage),
                'question_time' => $stage->question_time,
                'questions' => CompetitionQuestionResource::collection($questions),
            ]);
        } catch (Exception $e) {
            return response_api(false, 500, $e->getMessage(), []);
        }
    }

    public function attemptQuestions(int $attemptId, int $userId)
    {
        try {
            $attempt = CompetitionAttempt::query()
                ->with('stage')
                ->where('user_id', $userId)
                ->find($attemptId);

            if (!$attempt) {
                return response_api(false, 404, __('app.competition_attempt_not_found'), empObj());
            }

            if ($attempt->status !== CompetitionAttempt::STATUS_IN_PROGRESS) {
                return response_api(false, 422, __('app.competition_attempt_already_finished'), empObj());
            }

            $this->ensureAttemptHasQuestionPool($attempt);
            $attempt->refresh();

            $questions = $this->questionsForAttempt($attempt);

            return response_api(true, 200, null, [
                'attempt' => new CompetitionAttemptResource($attempt),
                'question_time' => $attempt->stage->question_time,
                'total_questions' => $attempt->total_questions,
                'questions' => CompetitionQuestionResource::collection($questions),
            ]);
        } catch (Exception $e) {
            return response_api(false, 500, $e->getMessage(), []);
        }
    }

    public function start(int $stageId, int $userId)
    {
        try {
            $stage = CompetitionStage::query()
                ->where('status', CompetitionStage::STATUS_ACTIVE)
                ->withCount('activeQuestions')
                ->find($stageId);

            if (!$stage) {
                return response_api(false, 404, __('app.competition_stage_not_found'), empObj());
            }

            if ($stage->active_questions_count < 1) {
                return response_api(false, 422, __('app.competition_no_questions'), empObj());
            }

            $configuredCount = (int) ($stage->stage_number_of_questions ?? 0);
            if ($configuredCount > 0 && $stage->active_questions_count < $configuredCount) {
                return response_api(false, 422, __('app.competition_insufficient_active_questions'), [
                    'stage_number_of_questions' => $configuredCount,
                    'active_questions_count' => $stage->active_questions_count,
                ]);
            }

            if (!$this->hasCompletedPreviousStages($userId, $stage)) {
                return response_api(false, 422, __('app.reward_not_earned'), empObj());
            }

            $cooldown = $this->cooldownResponse($userId);
            if ($cooldown) {
                return $cooldown;
            }

            $existing = CompetitionAttempt::query()
                ->where('user_id', $userId)
                ->where('status', CompetitionAttempt::STATUS_IN_PROGRESS)
                ->first();

            if ($existing) {
                if ((int) $existing->competition_stage_id !== (int) $stageId) {
                    return response_api(false, 422, __('app.competition_has_active_attempt'), [
                        'attempt_id' => $existing->id,
                        'competition_stage_id' => $existing->competition_stage_id,
                    ]);
                }

                $existing->load('stage');
                $this->ensureAttemptHasQuestionPool($existing);
                $existing->refresh();

                $questions = $this->questionsForAttempt($existing);

                return response_api(true, 200, null, [
                    'attempt' => new CompetitionAttemptResource($existing),
                    'question_time' => $existing->stage->question_time,
                    'total_questions' => $existing->total_questions,
                    'questions' => CompetitionQuestionResource::collection($questions),
                ]);
            }

            $selectedIds = $this->randomOrderedQuestionIdsForStage($stage);

            $attempt = CompetitionAttempt::create([
                'user_id' => $userId,
                'competition_stage_id' => $stage->id,
                'status' => CompetitionAttempt::STATUS_IN_PROGRESS,
                'total_questions' => count($selectedIds),
                'selected_question_ids' => $selectedIds,
                'started_at' => now(),
            ]);

            $attempt->load('stage');

            $questions = $this->questionsForAttempt($attempt);

            return response_api(true, 200, null, [
                'attempt' => new CompetitionAttemptResource($attempt),
                'question_time' => $stage->question_time,
                'total_questions' => $attempt->total_questions,
                'questions' => CompetitionQuestionResource::collection($questions),
            ]);
        } catch (Exception $e) {
            return response_api(false, 500, $e->getMessage(), []);
        }
    }

    public function submit(int $attemptId, int $userId, array $answersPayload)
    {
        try {
            return DB::transaction(function () use ($attemptId, $userId, $answersPayload) {
                $attempt = CompetitionAttempt::query()
                    ->with('stage')
                    ->where('user_id', $userId)
                    ->lockForUpdate()
                    ->find($attemptId);

                if (!$attempt) {
                    return response_api(false, 404, __('app.competition_attempt_not_found'), empObj());
                }

                if ($attempt->status !== CompetitionAttempt::STATUS_IN_PROGRESS) {
                    return response_api(false, 422, __('app.competition_attempt_already_finished'), empObj());
                }

                $this->ensureAttemptHasQuestionPool($attempt);
                $attempt->refresh();

                $stage = $attempt->stage;
                $questions = $this->questionsForAttempt($attempt)->keyBy('id');

                if ($questions->isEmpty()) {
                    return response_api(false, 422, __('app.competition_no_questions'), empObj());
                }

                if (count($answersPayload) !== $questions->count()) {
                    return response_api(false, 422, __('app.competition_answer_all_questions'), empObj());
                }

                $submittedQuestionIds = collect($answersPayload)
                    ->pluck('competition_question_id')
                    ->map(fn ($questionId) => (int) $questionId);

                if ($submittedQuestionIds->unique()->count() !== $questions->count()) {
                    return response_api(false, 422, __('app.competition_answer_all_questions'), empObj());
                }

                $correct = 0;
                $attemptAnswers = [];

                foreach ($answersPayload as $item) {
                    $questionId = (int) $item['competition_question_id'];
                    $answerId = (int) $item['competition_answer_id'];

                    if (!$questions->has($questionId)) {
                        return response_api(false, 422, __('app.competition_invalid_question'), empObj());
                    }

                    $question = $questions->get($questionId);
                    $selected = $question->answers->firstWhere('id', $answerId);

                    if (!$selected) {
                        return response_api(false, 422, __('app.competition_invalid_answer'), empObj());
                    }

                    $isCorrect = (bool) $selected->is_correct;
                    if ($isCorrect) {
                        $correct++;
                    }

                    $attemptAnswers[] = [
                        'competition_attempt_id' => $attempt->id,
                        'competition_question_id' => $questionId,
                        'competition_answer_id' => $answerId,
                        'is_correct' => $isCorrect,
                        'time_spent_seconds' => $item['time_spent_seconds'] ?? null,
                    ];
                }

                foreach ($attemptAnswers as $attemptAnswer) {
                    CompetitionAttemptAnswer::create($attemptAnswer);
                }

                $total = $questions->count();
                $user = User::query()->lockForUpdate()->findOrFail($userId);

                // A stage pays out once. Replays are still allowed (the cooldown
                // governs those) but they no longer credit the wallet — otherwise
                // the easiest stage could be re-won every cooldown period forever.
                // `wallet_credited` was already being written here; it was simply
                // never read back, so nothing enforced the limit.
                $alreadyPaid = CompetitionAttempt::query()
                    ->where('user_id', $userId)
                    ->where('competition_stage_id', $stage->id)
                    ->where('wallet_credited', true)
                    ->where('id', '!=', $attempt->id)
                    ->lockForUpdate()
                    ->exists();

                // Rounded to 2dp to match users.wallet decimal(10,2); rounding to 3
                // made the ledger disagree with the balance it claimed to record.
                $prizeEarned = ($total > 0 && !$alreadyPaid)
                    ? round(((float) $stage->prize) * ($correct / $total), 2)
                    : 0;

                $attempt->update([
                    'status' => CompetitionAttempt::STATUS_COMPLETED,
                    'correct_answers' => $correct,
                    'total_questions' => $total,
                    'prize_earned' => $prizeEarned,
                    'completed_at' => now(),
                ]);

                if ($prizeEarned > 0) {
                    $user->wallet = round((float) $user->wallet + $prizeEarned, 2);
                    $user->save();

                    walletTransaction(
                        $user->id,
                        'competition_prize_stage_' . $stage->id,
                        $prizeEarned,
                        $user->wallet
                    );

                    $attempt->update(['wallet_credited' => true]);
                }

                $attempt->load(['stage', 'answers']);

                return response_api(true, 200, __('app.competition_completed'), [
                    'attempt' => new CompetitionAttemptResource($attempt),
                    'wallet_balance' => (float) $user->wallet,
                ]);
            });
        } catch (Exception $e) {
            // Raw messages leaked SQL (e.g. the duplicate-key error raised when
            // the same question is submitted twice) straight to the client.
            Log::error('Competition submit failed', [
                'attempt_id' => $attemptId,
                'user_id' => $userId,
                'message' => $e->getMessage(),
            ]);

            return response_api(false, 500, __('app.something_went_wrong'), empObj());
        }
    }

    /**
     * Pick question IDs for this session: random subset size based on stage_number_of_questions (or all), random order.
     *
     * @return array<int, int>
     */
    private function randomOrderedQuestionIdsForStage(CompetitionStage $stage): array
    {
        $ids = CompetitionQuestion::query()
            ->where('competition_stage_id', $stage->id)
            ->where('status', CompetitionQuestion::STATUS_ACTIVE)
            ->orderBy('sort_by')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $configured = (int) ($stage->stage_number_of_questions ?? 0);
        $take = $configured > 0 ? min($configured, count($ids)) : count($ids);

        shuffle($ids);

        return array_values(array_slice($ids, 0, $take));
    }

    private function ensureAttemptHasQuestionPool(CompetitionAttempt $attempt): void
    {
        $attempt->loadMissing('stage');

        if (!empty($attempt->selected_question_ids)) {
            return;
        }

        $ids = $this->randomOrderedQuestionIdsForStage($attempt->stage);

        $attempt->update([
            'selected_question_ids' => $ids,
            'total_questions' => count($ids),
        ]);
    }

    /**
     * Questions for this attempt in stored order (same random draw until submit).
     *
     * @return Collection<int, CompetitionQuestion>
     */
    private function questionsForAttempt(CompetitionAttempt $attempt): Collection
    {
        $attempt->loadMissing('stage');

        $ids = $attempt->selected_question_ids;

        if (empty($ids) || !is_array($ids)) {
            return $this->questionsForStagePlay($attempt->stage);
        }

        $ids = array_map('intval', $ids);

        $models = CompetitionQuestion::query()
            ->whereIn('id', $ids)
            ->with(['answers' => fn ($q) => $q->where('status', CompetitionAnswer::STATUS_ACTIVE)->orderBy('sort_by')])
            ->get()
            ->keyBy('id');

        return collect($ids)
            ->map(fn (int $id) => $models->get($id))
            ->filter();
    }

    private function intervalMinutes(): int
    {
        $minutes = (int) settingByKey('competition_interval_minutes');

        return $minutes > 0 ? $minutes : 60;
    }

    private function hasCompletedPreviousStages(int $userId, CompetitionStage $stage): bool
    {
        $previousStageIds = CompetitionStage::query()
            ->where(function ($query) use ($stage) {
                $query->where('sort_by', '<', $stage->sort_by)
                    ->orWhere(function ($query) use ($stage) {
                        $query->where('sort_by', $stage->sort_by)
                            ->where('id', '<', $stage->id);
                    });
            })
            ->orderBy('sort_by')
            ->orderBy('id')
            ->pluck('id');

        foreach ($previousStageIds as $previousStageId) {
            $completed = CompetitionAttempt::query()
                ->where('user_id', $userId)
                ->where('competition_stage_id', $previousStageId)
                ->where('status', CompetitionAttempt::STATUS_COMPLETED)
                ->where('total_questions', '>', 0)
                ->whereColumn('correct_answers', '>=', 'total_questions')
                ->exists();

            if (!$completed) {
                return false;
            }
        }

        return true;
    }

    private function cooldownResponse(int $userId)
    {
        $lastCompleted = CompetitionAttempt::query()
            ->where('user_id', $userId)
            ->where('status', CompetitionAttempt::STATUS_COMPLETED)
            ->whereNotNull('completed_at')
            ->orderByDesc('completed_at')
            ->first();

        if (!$lastCompleted) {
            return null;
        }

        $canPlayAt = Carbon::parse($lastCompleted->completed_at)->addMinutes($this->intervalMinutes());

        if ($canPlayAt->isFuture()) {
            return response_api(false, 422, __('app.competition_cooldown'), [
                'can_play_at' => $canPlayAt->format('Y-m-d H:i:s'),
                'remaining_minutes' => (int) now()->diffInMinutes($canPlayAt),
            ]);
        }

        return null;
    }

    /**
     * Preview list for stage browser (sorted, limited). Play uses attempt snapshot instead.
     *
     * @return Collection<int, CompetitionQuestion>
     */
    private function questionsForStagePlay(CompetitionStage $stage): Collection
    {
        $query = CompetitionQuestion::query()
            ->where('competition_stage_id', $stage->id)
            ->where('status', CompetitionQuestion::STATUS_ACTIVE)
            ->orderBy('sort_by');

        $limit = (int) ($stage->stage_number_of_questions ?? 0);
        if ($limit > 0) {
            $query->limit($limit);
        }

        return $query->with(['answers' => fn ($q) => $q->where('status', CompetitionAnswer::STATUS_ACTIVE)->orderBy('sort_by')])
            ->get();
    }
}
