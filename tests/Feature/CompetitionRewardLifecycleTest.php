<?php

namespace Tests\Feature;

use App\Models\CompetitionAnswer;
use App\Models\CompetitionAttempt;
use App\Models\CompetitionQuestion;
use App\Models\CompetitionStage;
use App\Models\User;
use App\Repositories\Eloquents\CompetitionEloquent;
use App\Services\Rewards\Exceptions\RewardAlreadyClaimedException;
use App\Services\Rewards\RewardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompetitionRewardLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(float $wallet = 0): User
    {
        return User::query()->create([
            'name' => 'Competition User',
            'phone' => '9659' . random_int(100000, 999999),
            'wallet' => $wallet,
            'is_active' => true,
            'is_verify' => true,
        ]);
    }

    /** @return array<int, CompetitionStage> */
    private function makeStages(): array
    {
        return collect(config('rewards.levels'))
            ->map(function ($amount, $level) {
                static $sortBy = 0;
                $sortBy++;

                return CompetitionStage::query()->create([
                    'name' => $level,
                    'status' => CompetitionStage::STATUS_ACTIVE,
                    'question_time' => 60,
                    'prize' => $amount,
                    'stage_number_of_questions' => 1,
                    'sort_by' => $sortBy,
                ]);
            })
            ->values()
            ->all();
    }

    private function completeStage(User $user, CompetitionStage $stage, bool $perfect = true, bool $walletCredited = false): CompetitionAttempt
    {
        return CompetitionAttempt::query()->create([
            'user_id' => $user->id,
            'competition_stage_id' => $stage->id,
            'status' => CompetitionAttempt::STATUS_COMPLETED,
            'correct_answers' => $perfect ? 1 : 0,
            'total_questions' => 1,
            'prize_earned' => $perfect ? $stage->prize : 0,
            'wallet_credited' => $walletCredited,
            'started_at' => now()->subMinutes(62),
            'completed_at' => now()->subMinutes(61),
        ]);
    }

    private function addQuestion(CompetitionStage $stage): array
    {
        $question = CompetitionQuestion::query()->create([
            'competition_stage_id' => $stage->id,
            'name' => 'Question',
            'status' => CompetitionQuestion::STATUS_ACTIVE,
            'sort_by' => 1,
        ]);

        $answer = CompetitionAnswer::query()->create([
            'competition_question_id' => $question->id,
            'name' => 'Correct answer',
            'status' => CompetitionAnswer::STATUS_ACTIVE,
            'sort_by' => 1,
            'is_correct' => true,
        ]);

        return [$question, $answer];
    }

    public function test_mobile_reward_response_only_marks_the_completed_level_as_earned(): void
    {
        $user = $this->makeUser();
        [$levelOne] = $this->makeStages();
        $this->completeStage($user, $levelOne);

        $response = $this->actingAs($user, 'api')->getJson('/api/v1/rewards-claim');

        $response->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('statusCode', 200)
            ->assertJsonPath('items.levels.0.level', 'level_one')
            ->assertJsonPath('items.levels.0.earned', true)
            ->assertJsonPath('items.levels.0.claimed', false)
            ->assertJsonPath('items.levels.1.earned', false)
            ->assertJsonPath('items.levels.2.earned', false);
    }

    public function test_incorrect_answers_do_not_earn_a_level(): void
    {
        $user = $this->makeUser();
        [$levelOne] = $this->makeStages();
        $this->completeStage($user, $levelOne, perfect: false);

        $status = app(RewardService::class)->statusFor($user->id);

        $this->assertFalse($status[0]['earned']);
    }

    public function test_user_cannot_start_level_two_before_perfectly_completing_level_one(): void
    {
        $user = $this->makeUser();
        [$levelOne, $levelTwo] = $this->makeStages();
        $this->addQuestion($levelTwo);

        $blocked = app(CompetitionEloquent::class)->start($levelTwo->id, $user->id);

        $this->assertSame(200, $blocked->getStatusCode());
        $this->assertSame(422, $blocked->getData(true)['statusCode']);
        $this->assertFalse($blocked->getData(true)['status']);

        $this->completeStage($user, $levelOne);

        $allowed = app(CompetitionEloquent::class)->start($levelTwo->id, $user->id);

        $this->assertSame(200, $allowed->getStatusCode());
        $this->assertTrue($allowed->getData(true)['status']);
    }

    public function test_submit_credits_wallet_and_prevents_a_second_reward_claim(): void
    {
        $user = $this->makeUser();
        [$levelOne] = $this->makeStages();
        [$question, $answer] = $this->addQuestion($levelOne);
        $attempt = CompetitionAttempt::query()->create([
            'user_id' => $user->id,
            'competition_stage_id' => $levelOne->id,
            'status' => CompetitionAttempt::STATUS_IN_PROGRESS,
            'total_questions' => 1,
            'selected_question_ids' => [$question->id],
            'started_at' => now(),
        ]);

        $response = app(CompetitionEloquent::class)->submit($attempt->id, $user->id, [[
            'competition_question_id' => $question->id,
            'competition_answer_id' => $answer->id,
        ]]);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame(10.0, (float) $user->fresh()->wallet);
        $this->assertTrue($attempt->fresh()->wallet_credited);
        $this->assertTrue(app(RewardService::class)->hasClaimed($user->id, 'level_one'));

        $this->expectException(RewardAlreadyClaimedException::class);

        app(RewardService::class)->claim($user->id, 'level_one');
    }

    public function test_submit_rejects_duplicate_question_ids_without_saving_partial_answers(): void
    {
        $user = $this->makeUser();
        [$levelOne] = $this->makeStages();
        [$firstQuestion, $firstAnswer] = $this->addQuestion($levelOne);
        [$secondQuestion] = $this->addQuestion($levelOne);
        $attempt = CompetitionAttempt::query()->create([
            'user_id' => $user->id,
            'competition_stage_id' => $levelOne->id,
            'status' => CompetitionAttempt::STATUS_IN_PROGRESS,
            'total_questions' => 2,
            'selected_question_ids' => [$firstQuestion->id, $secondQuestion->id],
            'started_at' => now(),
        ]);

        $response = app(CompetitionEloquent::class)->submit($attempt->id, $user->id, [
            [
                'competition_question_id' => $firstQuestion->id,
                'competition_answer_id' => $firstAnswer->id,
            ],
            [
                'competition_question_id' => $firstQuestion->id,
                'competition_answer_id' => $firstAnswer->id,
            ],
        ]);

        $this->assertSame(422, $response->getData(true)['statusCode']);
        $this->assertDatabaseCount('competition_attempt_answers', 0);
        $this->assertSame(CompetitionAttempt::STATUS_IN_PROGRESS, $attempt->fresh()->status);
        $this->assertSame(0.0, (float) $user->fresh()->wallet);
    }

    public function test_mobile_can_claim_using_the_reward_amount_without_response_changes(): void
    {
        $user = $this->makeUser();
        [$levelOne] = $this->makeStages();
        $this->completeStage($user, $levelOne);

        $response = $this->actingAs($user, 'api')->postJson('/api/v1/rewards-claim', [
            'level' => '10',
        ]);

        $response->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('statusCode', 200)
            ->assertJsonPath('items.level', 'level_one')
            ->assertJsonPath('items.wallet_balance', 10);
    }

    public function test_legacy_auto_credited_attempt_is_reported_as_claimed_and_cannot_pay_twice(): void
    {
        $user = $this->makeUser(wallet: 10);
        [$levelOne] = $this->makeStages();
        $this->completeStage($user, $levelOne, walletCredited: true);
        $service = app(RewardService::class);

        $this->assertTrue($service->statusFor($user->id)[0]['claimed']);

        try {
            $service->claim($user->id, 'level_one');
            $this->fail('Legacy credited reward was paid twice.');
        } catch (RewardAlreadyClaimedException) {
            $this->assertSame(10.0, (float) $user->fresh()->wallet);
        }
    }
}
