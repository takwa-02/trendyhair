<?php

namespace App\Services\Rewards;

use App\Models\CompetitionAttempt;
use App\Models\CompetitionStage;
use App\Models\RewardClaim;
use App\Models\User;
use App\Services\Rewards\Exceptions\RewardAlreadyClaimedException;
use App\Services\Rewards\Exceptions\RewardNotEarnedException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class RewardService
{
    /**
     * Credit a user's wallet for a claimable reward level.
     *
     * Safe against replay and concurrency:
     *  - the whole operation runs in one transaction;
     *  - the user row is locked for the duration, so two requests cannot
     *    interleave a read-modify-write on the balance;
     *  - the unique index on (user_id, level) rejects a second claim even if
     *    two requests pass the lock in sequence.
     *
     * @throws RewardNotEarnedException when the user has not met the level's criteria
     * @throws RewardAlreadyClaimedException when the level was already claimed
     */
    public function claim(int $userId, string $level): float
    {
        $amount = $this->amountForLevel($level);

        try {
            return DB::transaction(function () use ($userId, $level, $amount) {
                $user = User::query()->lockForUpdate()->findOrFail($userId);

                if (!$this->hasEarned($user, $level)) {
                    throw new RewardNotEarnedException;
                }

                if ($this->hasClaimed($user->id, $level)) {
                    throw new RewardAlreadyClaimedException;
                }

                RewardClaim::create([
                    'user_id' => $user->id,
                    'level' => $level,
                    'amount' => $amount,
                ]);

                $user->increment('wallet', $amount);
                $user->refresh();

                // Ledger is written after the balance change and records the
                // resulting balance, matching CompetitionEloquent::submit().
                walletTransaction($user->id, "rewards_claimed_{$level}", $amount, $user->wallet);

                return (float) $user->wallet;
            });
        } catch (UniqueConstraintViolationException) {
            throw new RewardAlreadyClaimedException;
        }
    }

    /**
     * Whether the user has already claimed this level.
     */
    public function hasClaimed(int $userId, string $level): bool
    {
        if (RewardClaim::query()
            ->where('user_id', $userId)
            ->where('level', $level)
            ->exists()) {
            return true;
        }

        $stage = $this->stageForLevel($level);

        return $stage !== null && CompetitionAttempt::query()
            ->where('user_id', $userId)
            ->where('competition_stage_id', $stage->id)
            ->where('wallet_credited', true)
            ->exists();
    }

    /**
     * Levels the user is entitled to, with claim state — lets the client render
     * the rewards screen without guessing.
     *
     * @return array<int, array{level: string, amount: float, earned: bool, claimed: bool}>
     */
    public function statusFor(int $userId): array
    {
        $user = User::query()->findOrFail($userId);
        $levels = [];

        foreach ((array) config('rewards.levels', []) as $level => $amount) {
            $levels[] = [
                'level' => $level,
                'amount' => (float) $amount,
                'earned' => $this->hasEarned($user, $level),
                'claimed' => $this->hasClaimed($userId, $level),
            ];
        }

        return $levels;
    }

    /**
     * Whether the user has met the criteria for a level.
     *
     * ---------------------------------------------------------------------
     * TODO(product): the criteria for each level are not defined anywhere in
     * this codebase, so this currently returns true — preserving the previous
     * behaviour, where any authenticated caller could claim any level.
     *
     * The replay exploit is closed regardless: the unique index caps a user at
     * one claim per level. But until real criteria are implemented, a user can
     * still claim all three levels without earning them, for a bounded
     * one-off cost of the configured total per account.
     *
     * Implement this against whatever "level" means for the product, e.g.
     * completed competition stages:
     *
     *     $required = config("rewards.criteria.{$level}.completed_stages", 0);
     *     return CompetitionAttempt::query()
     *         ->where('user_id', $user->id)
     *         ->where('status', CompetitionAttempt::STATUS_COMPLETED)
     *         ->distinct('competition_stage_id')
     *         ->count('competition_stage_id') >= $required;
     * ---------------------------------------------------------------------
     */
    private function hasEarned(User $user, string $level): bool
    {
        $stage = $this->stageForLevel($level);

        if ($stage === null) {
            return false;
        }

        return CompetitionAttempt::query()
            ->where('user_id', $user->id)
            ->where('competition_stage_id', $stage->id)
            ->where('status', CompetitionAttempt::STATUS_COMPLETED)
            ->where('total_questions', '>', 0)
            ->whereColumn('correct_answers', '>=', 'total_questions')
            ->exists();
    }

    private function stageForLevel(string $level): ?CompetitionStage
    {
        $levelIndex = array_search($level, array_keys((array) config('rewards.levels', [])), true);

        if ($levelIndex === false) {
            return null;
        }

        return CompetitionStage::query()
            ->orderBy('sort_by')
            ->orderBy('id')
            ->offset($levelIndex)
            ->first();
    }

    private function amountForLevel(string $level): float
    {
        $amount = config("rewards.levels.{$level}");

        if ($amount === null) {
            // Unreachable via the API — ClaimRewardRequest restricts `level` to
            // the configured keys. Guards direct calls from jobs or commands.
            throw new \InvalidArgumentException("Unknown reward level [{$level}].");
        }

        return (float) $amount;
    }
}
