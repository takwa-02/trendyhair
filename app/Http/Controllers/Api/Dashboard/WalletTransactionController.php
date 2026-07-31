<?php

namespace App\Http\Controllers\Api\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Resources\WalletTransactionResource;
use App\Models\WalletTransaction;
use Illuminate\Http\Request;

/**
 * Wallet ledger for the dashboard.
 *
 * Backs the "سجل العمليات" table on the wallets screen, which previously
 * displayed three hardcoded rows. Read-only by design: balances are moved by
 * the competition, reward-claim and order flows, never by hand from here.
 */
class WalletTransactionController extends Controller
{
    public function index(Request $request)
    {
        $pageSize = (int) ($request->page_size ?: max_pagination());
        $pageNumber = max(1, (int) ($request->page_number ?: 1));

        $query = WalletTransaction::query()
            ->with('user')
            ->when($request->user_id, fn ($q) => $q->where('user_id', $request->user_id))
            // "credit" / "debit" — the sign of `cost` is the source of truth.
            ->when($request->direction === 'credit', fn ($q) => $q->where('cost', '>=', 0))
            ->when($request->direction === 'debit', fn ($q) => $q->where('cost', '<', 0))
            ->when($request->search, function ($q) use ($request) {
                $term = '%' . $request->search . '%';
                $q->where(function ($inner) use ($term) {
                    $inner->where('action', 'like', $term)
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $term)
                            ->orWhere('phone', 'like', $term));
                });
            })
            ->orderByDesc('id');

        $count = $query->count();
        $pageCount = page_count($count, $pageSize);

        $transactions = $query
            ->skip(($pageNumber - 1) * $pageSize)
            ->take($pageSize)
            ->get();

        return response_api(true, 200, null, [
            'transactions' => WalletTransactionResource::collection($transactions),
            'pagination' => [
                'current_page' => $pageNumber,
                'total_pages' => $pageCount,
                'total_items' => $count,
                'page_size' => $pageSize,
            ],
        ]);
    }
}
