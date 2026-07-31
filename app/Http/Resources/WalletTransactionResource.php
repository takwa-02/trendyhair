<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WalletTransactionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            // Raw action key, e.g. "competition_prize_stage_3", "payment_order",
            // "rewards_claimed_level_one", "refund_order_12".
            'action' => $this->action,
            // Signed: positive credited, negative spent.
            'amount' => (float) $this->cost,
            // Balance immediately AFTER this transaction.
            'balance' => (float) $this->balance,
            'direction' => ((float) $this->cost) < 0 ? 'debit' : 'credit',
            'created_at' => $this->created_at,

            // Only present on the admin listing, which eager-loads the user.
            'user' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'phone' => $this->user->phone,
            ]),
        ];
    }
}
