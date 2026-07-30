<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Reward\ClaimRewardRequest;
use App\Services\Rewards\Exceptions\RewardAlreadyClaimedException;
use App\Services\Rewards\Exceptions\RewardNotEarnedException;
use App\Services\Rewards\RewardService;

class RewardController extends Controller
{
    public function __construct(private readonly RewardService $rewards) {}

    public function index()
    {
        return response_api(true, 200, null, [
            'levels' => $this->rewards->statusFor(authApiId()),
        ]);
    }

    public function claim(ClaimRewardRequest $request)
    {
        $level = (string) $request->validated('level');

        try {
            $balance = $this->rewards->claim(authApiId(), $level);
        } catch (RewardAlreadyClaimedException) {
            return response_api(false, 422, __('app.reward_already_claimed'), empObj());
        } catch (RewardNotEarnedException) {
            return response_api(false, 422, __('app.reward_not_earned'), empObj());
        }

        return response_api(true, 200, null, [
            'level' => $level,
            'wallet_balance' => $balance,
        ]);
    }
}
