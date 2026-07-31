<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\WalletTransactionResource;
use App\Models\WalletTransaction;
use Illuminate\Http\Request;

/**
 * The signed-in customer's own wallet history.
 *
 * The app's wallet screen previously rendered a hardcoded DEMO list, so the
 * history a customer saw had no relationship to their actual balance. The
 * ledger has always been written (every credit and debit calls
 * walletTransaction()); it simply had no endpoint to read it back.
 */
class WalletTransactionController extends Controller
{
    public function index(Request $request)
    {
        $pageSize = (int) ($request->page_size ?: max_pagination());
        $pageNumber = max(1, (int) ($request->page_number ?: 1));

        $query = WalletTransaction::query()
            ->where('user_id', authApiId())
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
