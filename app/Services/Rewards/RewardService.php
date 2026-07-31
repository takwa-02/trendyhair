<?php

namespace App\Services\Rewards;

use App\Models\CompetitionAttempt;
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
        return RewardClaim::query()
            ->where('user_id', $userId)
            ->where('level', $level)
            ->exists();
    }

    /**
     * Levels the user is entitled to, with claim state — lets the client render
     * the rewards screen without guessing.
     *
     * @return array<int, array{level: string, amount: float, earned: bool, claimed: bool, required_stages: int, completed_stages: int}>
     */
    public function statusFor(int $userId): array
    {
        $user = User::query()->findOrFail($userId);
        $claimed = RewardClaim::query()
            ->where('user_id', $userId)
            ->pluck('level')
            ->all();

        // Counted once for the whole screen rather than per level.
        $completedStages = $this->completedStageCount($user);

        $levels = [];

        foreach ((array) config('rewards.levels', []) as $level => $amount) {
            $required = (int) config("rewards.criteria.{$level}.completed_stages", 0);

            $levels[] = [
                'level' => $level,
                'amount' => (float) $amount,
                'earned' => $completedStages >= $required,
                'claimed' => in_array($level, $claimed, true),
                // Lets the client show "2 of 3 stages" instead of just locked.
                'required_stages' => $required,
                'completed_stages' => $completedStages,
            ];
        }

        return $levels;
    }

    /**
     * Whether the user has met the criteria for a level.
     *
     * A level is earned by completing a configured number of DISTINCT
     * competition stages. Distinct matters: replaying one stage must not
     * accumulate toward a claim, or a single easy stage unlocks everything.
     *
     * Thresholds live in config/rewards.php so they can be retuned without a
     * code change. A level with no configured criteria requires 0 stages,
     * which reproduces the old always-claimable behaviour — so an unconfigured
     * level fails open by design rather than locking users out of a reward
     * they can see on the rewards screen.
     */
    private function hasEarned(User $user, string $level): bool
    {
        $required = (int) config("rewards.criteria.{$level}.completed_stages", 0);

        if ($required <= 0) {
            return true;
        }

        return $this->completedStageCount($user) >= $required;
    }

    /**
     * Distinct competition stages the user has completed.
     */
    private function completedStageCount(User $user): int
    {
        return CompetitionAttempt::query()
            ->where('user_id', $user->id)
            ->where('status', CompetitionAttempt::STATUS_COMPLETED)
            ->distinct()
            ->count('competition_stage_id');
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
