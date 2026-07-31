<?php

namespace App\Http\Requests\Api\Order;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true; // User must be authenticated (handled by middleware)
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * Note: `wallet_amount` is deliberately absent. The client may still send
     * it (older app builds do) but the server ignores it entirely and computes
     * the applied wallet amount itself — trusting it was how a client could
     * take the discount without being debited.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'governorate_id' => ['required', 'integer', 'exists:governorates,id'],
            'city_id' => ['required', 'integer', 'exists:cities,id'],
            'use_wallet' => ['nullable', 'boolean'],
            // Only checked for presence here. The accepted set is owned by
            // OrderEloquent::normalizePaymentType(), which tolerates spacing
            // and casing variants the app sends ("Visa/Master", "debit card");
            // duplicating that as a strict whitelist would reject live traffic.
            'payment_type' => ['required', 'string'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
