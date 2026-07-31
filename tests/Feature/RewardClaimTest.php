<?php

namespace Tests\Feature;

use App\Models\CompetitionAttempt;
use App\Models\CompetitionStage;
use App\Models\RewardClaim;
use App\Models\User;
use App\Services\Rewards\Exceptions\RewardAlreadyClaimedException;
use App\Services\Rewards\RewardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RewardClaimTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(float $wallet = 0): User
    {
        return User::query()->create([
            'name' => 'Test User',
            'phone' => '9650000' . random_int(1000, 9999),
            'wallet' => $wallet,
            'is_active' => true,
            'is_verify' => true,
        ]);
    }

    private function earnLevel(User $user, string $level): void
    {
        $levels = array_keys(config('rewards.levels'));

        foreach ($levels as $index => $configuredLevel) {
            CompetitionStage::query()->firstOrCreate(
                ['sort_by' => $index + 1],
                [
                    'name' => $configuredLevel,
                    'status' => CompetitionStage::STATUS_ACTIVE,
                    'question_time' => 60,
                    'prize' => config("rewards.levels.{$configuredLevel}"),
                ]
            );
        }

        $stage = CompetitionStage::query()
            ->orderBy('sort_by')
            ->orderBy('id')
            ->offset(array_search($level, $levels, true))
            ->firstOrFail();

        CompetitionAttempt::query()->create([
            'user_id' => $user->id,
            'competition_stage_id' => $stage->id,
            'status' => CompetitionAttempt::STATUS_COMPLETED,
            'correct_answers' => 1,
            'total_questions' => 1,
            'prize_earned' => $stage->prize,
            'wallet_credited' => false,
            'started_at' => now()->subMinute(),
            'completed_at' => now(),
        ]);
    }

    public function test_first_claim_credits_the_configured_amount(): void
    {
        $user = $this->makeUser(5);
        $this->earnLevel($user, 'level_three');

        $balance = app(RewardService::class)->claim($user->id, 'level_three');

        $this->assertSame(35.0, $balance);
        $this->assertSame(35.0, (float) $user->fresh()->wallet);
        $this->assertDatabaseHas('reward_claims', [
            'user_id' => $user->id,
            'level' => 'level_three',
        ]);
    }

    public function test_second_claim_of_same_level_is_rejected_and_does_not_credit(): void
    {
        $user = $this->makeUser(0);
        $this->earnLevel($user, 'level_three');
        $service = app(RewardService::class);

        $service->claim($user->id, 'level_three');

        $this->expectException(RewardAlreadyClaimedException::class);

        try {
            $service->claim($user->id, 'level_three');
        } finally {
            // The exploit was unbounded repetition; the balance must not move.
            $this->assertSame(30.0, (float) $user->fresh()->wallet);
            $this->assertSame(1, RewardClaim::query()->where('user_id', $user->id)->count());
        }
    }

    public function test_repeated_claims_cannot_farm_the_wallet(): void
    {
        $user = $this->makeUser(0);
        $this->earnLevel($user, 'level_three');
        $service = app(RewardService::class);

        for ($i = 0; $i < 10; $i++) {
            try {
                $service->claim($user->id, 'level_three');
            } catch (RewardAlreadyClaimedException) {
                // expected from the second iteration onward
            }
        }

        $this->assertSame(30.0, (float) $user->fresh()->wallet);
    }

    public function test_each_level_can_be_claimed_once(): void
    {
        $user = $this->makeUser(0);
        $service = app(RewardService::class);

        $this->earnLevel($user, 'level_one');
        $this->earnLevel($user, 'level_two');
        $this->earnLevel($user, 'level_three');

        $service->claim($user->id, 'level_one');
        $service->claim($user->id, 'level_two');
        $balance = $service->claim($user->id, 'level_three');

        $this->assertSame(60.0, $balance);
    }

    public function test_wallet_ledger_records_the_post_credit_balance(): void
    {
        $user = $this->makeUser(100);
        $this->earnLevel($user, 'level_one');

        app(RewardService::class)->claim($user->id, 'level_one');

        $this->assertDatabaseHas('wallet_transactions', [
            'user_id' => $user->id,
            'action' => 'rewards_claimed_level_one',
            'cost' => 10,
            'balance' => 110,
        ]);
    }

    public function test_unknown_level_is_rejected_by_validation(): void
    {
        $user = $this->makeUser(0);

        $response = $this->actingAs($user, 'api')
            ->postJson('/api/v1/rewards-claim', ['level' => 'level_ninety']);

        $response->assertJsonPath('status', false);
        $this->assertSame(0.0, (float) $user->fresh()->wallet);
        $this->assertDatabaseCount('reward_claims', 0);
    }
}
