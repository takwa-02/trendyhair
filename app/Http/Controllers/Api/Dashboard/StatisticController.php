<?php

namespace App\Http\Controllers\Api\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\CompetitionAttempt;
use App\Models\Order;
use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Dashboard headline figures.
 *
 * The dashboard's stat tiles were hardcoded literals (245.500 KWD sales, 18
 * orders, 1,240 customers, 450 KWD rewards) with invented trend percentages —
 * they never changed regardless of what the business did. Every figure here is
 * derived from real tables instead.
 */
class StatisticController extends Controller
{
    public function index()
    {
        $today = Carbon::today();
        $yesterday = Carbon::yesterday();

        // Only money that was actually captured counts as sales.
        $salesToday = $this->salesBetween($today, $today->copy()->endOfDay());
        $salesYesterday = $this->salesBetween($yesterday, $yesterday->copy()->endOfDay());

        $ordersToday = Order::query()->whereDate('created_at', $today)->count();
        $ordersYesterday = Order::query()->whereDate('created_at', $yesterday)->count();

        // "Active" = not soft-deleted and flagged active, matching how the
        // customers screen counts them.
        $activeCustomers = User::query()->where('is_active', 1)->count();
        $newCustomersToday = User::query()->whereDate('created_at', $today)->count();

        // Rewards granted = wallet credits that came from the competition or a
        // reward claim (positive amounts, excluding order refunds).
        $rewardsToday = $this->rewardsGrantedBetween($today, $today->copy()->endOfDay());
        $rewardsYesterday = $this->rewardsGrantedBetween($yesterday, $yesterday->copy()->endOfDay());

        return response_api(true, 200, null, [
            'sales_today' => [
                'value' => round($salesToday, 3),
                'previous' => round($salesYesterday, 3),
                'trend_percent' => $this->trend($salesToday, $salesYesterday),
            ],
            'orders_today' => [
                'value' => $ordersToday,
                'previous' => $ordersYesterday,
                'trend_percent' => $this->trend($ordersToday, $ordersYesterday),
            ],
            'active_customers' => [
                'value' => $activeCustomers,
                'new_today' => $newCustomersToday,
            ],
            'rewards_granted_today' => [
                'value' => round($rewardsToday, 3),
                'previous' => round($rewardsYesterday, 3),
                'trend_percent' => $this->trend($rewardsToday, $rewardsYesterday),
            ],
            // Distinct players who started a competition attempt today.
            'competition_plays_today' => CompetitionAttempt::query()
                ->whereDate('created_at', $today)
                ->distinct()
                ->count('user_id'),

            'totals' => [
                'orders' => Order::query()->count(),
                'customers' => User::query()->count(),
                // Credit sitting in customer wallets, i.e. the outstanding
                // liability the business still owes against.
                'wallet_outstanding' => round((float) User::query()->sum('wallet'), 3),
                'rewards_granted_all_time' => round($this->rewardsGrantedBetween(
                    Carbon::createFromTimestamp(0),
                    Carbon::now()
                ), 3),
                'wallet_spent_all_time' => round(abs((float) WalletTransaction::query()
                    ->where('action', 'payment_order')
                    ->sum('cost')), 3),
            ],
        ]);
    }

    private function salesBetween(Carbon $from, Carbon $to): float
    {
        return (float) Order::query()
            ->where('payment_status', Order::PAYMENT_PAID)
            ->whereBetween('created_at', [$from, $to])
            ->sum('total');
    }

    private function rewardsGrantedBetween(Carbon $from, Carbon $to): float
    {
        return (float) WalletTransaction::query()
            ->where('cost', '>', 0)
            ->where(function ($q) {
                $q->where('action', 'like', 'competition_prize_stage_%')
                    ->orWhere('action', 'like', 'rewards_claimed_%');
            })
            ->whereBetween('created_at', [$from, $to])
            ->sum(DB::raw('cost'));
    }

    /**
     * Percentage change vs the previous period. Null when there is no baseline,
     * so the client can show "—" instead of a meaningless +100%.
     */
    private function trend(float $current, float $previous): ?float
    {
        if ($previous <= 0) {
            return $current > 0 ? null : 0.0;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }
}
