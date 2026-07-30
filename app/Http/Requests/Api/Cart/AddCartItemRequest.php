<?php

namespace App\Http\Requests\Api\Cart;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Http;

class AddCartItemRequest extends FormRequest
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
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'product_id' => [
                'required',
                'integer',
                function ($attribute, $value, $fail) {
                    // Accept either local product id, local shopify_product_id, or a live Shopify product id.
                    $product = \App\Models\Product::query()
                        ->where('id', $value)
                        ->orWhere('shopify_product_id', $value)
                        ->first();

                    if ($product && $product->is_active) {
                        return;
                    }

                    $shopifyProduct = $this->fetchShopifyProduct((int) $value);
                    if (!$shopifyProduct) {
                        $fail('The selected product is not available.');
                    }
                }
            ],

            'quantity' => [
                'required',
                'integer',
                'min:1',
                'max:100', // Maximum quantity per item
                function ($attribute, $value, $fail) {
                    if (!$this->product_id) {
                        return;
                    }

                    $product = \App\Models\Product::query()
                        ->where('id', $this->product_id)
                        ->orWhere('shopify_product_id', $this->product_id)
                        ->first();

                    if ($product) {
                        if ($product->quantity < $value) {
                            $fail("Only {$product->quantity} items available in stock.");
                        }
                        return;
                    }

                    $shopifyProduct = $this->fetchShopifyProduct((int) $this->product_id);
                    $stock = (int) data_get($shopifyProduct, 'variants.0.inventory_quantity', 0);
                    if ($shopifyProduct && $stock > 0 && $value > $stock) {
                        $fail("Only {$stock} items available in stock.");
                    }
                }
            ],
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'product_id.required' => 'Product ID is required.',
            'quantity.required' => 'Quantity is required.',
            'quantity.min' => 'Quantity must be at least 1.',
            'quantity.max' => 'Quantity cannot exceed 100.',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     */
    public function attributes(): array
    {
        return [
            'product_id' => 'product',
        ];
    }

    private function fetchShopifyProduct(int $productId): ?array
    {
        if ($productId <= 0) {
            return null;
        }

        $storeDomain = (string) config('services.shopify.store_domain');
        $adminToken = (string) config('services.shopify.admin_access_token');
        $apiVersion = (string) config('services.shopify.api_version', '2024-10');
        if ($storeDomain === '' || $adminToken === '') {
            return null;
        }

        $response = Http::withHeaders([
            'X-Shopify-Access-Token' => $adminToken,
        ])->get("https://{$storeDomain}/admin/api/{$apiVersion}/products/{$productId}.json", [
            'fields' => 'id,status,variants',
        ]);

        if (!$response->successful()) {
            return null;
        }

        $product = $response->json('product');
        if (!is_array($product)) {
            return null;
        }

        return (string) ($product['status'] ?? 'active') === 'active' ? $product : null;
    }
}
