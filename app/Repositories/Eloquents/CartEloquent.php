<?php

namespace App\Repositories\Eloquents;

use App\Http\Resources\CartResource;
use App\Models\Cart;
use App\Models\Product;
use App\Repositories\Uploader;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CartEloquent extends Uploader
{

    protected $cart;

    public function __construct(Cart $cart)
    {
        $this->cart = $cart;
    }

    /**
     * Get user's cart
     */
    public function index($request)
    {
        try {
            $user = authApi();
            $cart = $this->cart->getActiveCart($user->id);

            if (!$cart) {
                // Create empty cart if doesn't exist
                $cart = $this->cart->firstOrCreateActiveCart($user->id);
            }

            $cart->load('items.product');

            // Calculate totals if requested
            $cart->calculateTotals()->save();

            return response_api(true, 200, null, new CartResource($cart));
        } catch (\Exception $e) {
            return response_api(false, 500, $e->getMessage(), []);
        }
    }

    /**
     * Add item to cart
     */
    public function addItem($request)
    {
        try {
            $user = authApi();
            $cart = $this->cart->firstOrCreateActiveCart($user->id);

            $data = $request->validated();
            $resolvedProduct = $this->resolveCartProduct((int) $data['product_id']);
            if (!$resolvedProduct || !$resolvedProduct->is_active) {
                return response_api(false, 422, 'المنتج غير متاح حالياً', empObj());
            }

            if ($resolvedProduct->quantity < (int) $data['quantity']) {
                return response_api(false, 422, "Only {$resolvedProduct->quantity} items available in stock.", empObj());
            }

            // Check if item already exists
            $existingItem = $cart->items()
                ->where('product_id', $resolvedProduct->id)->first();

            if ($existingItem) {
                // Replace existing item
                $existingItem->update([
                    'quantity' => $data['quantity'],
                    'unit_price' => $resolvedProduct->price,
                    'discounted_price' => $resolvedProduct->discounted_price,
                ]);
            } else {
                // Add new item
                $cart->addItem(
                    $resolvedProduct->id,
                    $data['quantity'],
                    [
                        'selected_color' => $data['selected_color'] ?? null,
                        'selected_size' => $data['selected_size'] ?? null,
                        'selected_variant' => $data['selected_variant'] ?? null,
                        'notes' => $data['notes'] ?? null,
                    ]
                );
            }

            // Reload cart with items
            $cart->load('items.product');

            return response_api(
                true,
                200,
                'تم اضافة المنتج إلى السلة بنجاح',
                new CartResource($cart)
            );
        } catch (\Exception $e) {
            return response_api(false, 500, $e->getMessage(), []);
        }
    }

    private function resolveCartProduct(int $incomingProductId): ?Product
    {
        if ($incomingProductId <= 0) {
            return null;
        }

        $local = Product::query()
            ->where('id', $incomingProductId)
            ->orWhere('shopify_product_id', $incomingProductId)
            ->first();
        if ($local) {
            return $local;
        }

        $shopifyProduct = $this->fetchShopifyProductById($incomingProductId);
        if (!$shopifyProduct) {
            return null;
        }

        $variant = collect($shopifyProduct['variants'] ?? [])->first() ?? [];
        $priceMap = $this->mapShopifyVariantToLocalPrices(
            (float) ($variant['price'] ?? 0),
            (float) ($variant['compare_at_price'] ?? 0)
        );
        $name = trim((string) ($shopifyProduct['title'] ?? ''));
        $description = trim(strip_tags((string) ($shopifyProduct['body_html'] ?? '')));
        $shopifyId = (int) ($shopifyProduct['id'] ?? 0);
        if ($shopifyId <= 0 || $name === '') {
            return null;
        }

        $product = Product::query()->create([
            'sku' => $this->uniqueSkuFromShopify((string) ($variant['sku'] ?? ''), $shopifyId),
            'main_image' => data_get($shopifyProduct, 'image.src'),
            'price' => $priceMap['price'],
            'discounted_price' => $priceMap['discounted_price'],
            'quantity' => max((int) ($variant['inventory_quantity'] ?? 0), 0),
            'is_active' => (string) ($shopifyProduct['status'] ?? 'active') === 'active',
            'is_recently' => true,
            'type' => 'shopify',
            'shopify_product_id' => $shopifyId,
        ]);

        foreach (['ar', 'en'] as $language) {
            $product->translations()->updateOrCreate(
                ['language' => $language],
                [
                    'name' => $name,
                    'description' => $description !== '' ? $description : null,
                ]
            );
        }

        return $product;
    }

    private function fetchShopifyProductById(int $shopifyProductId): ?array
    {
        $storeDomain = (string) config('services.shopify.store_domain');
        $adminToken = (string) config('services.shopify.admin_access_token');
        $apiVersion = (string) config('services.shopify.api_version', '2024-10');
        if ($shopifyProductId <= 0 || $storeDomain === '' || $adminToken === '') {
            return null;
        }

        $response = Http::withHeaders([
            'X-Shopify-Access-Token' => $adminToken,
        ])->get("https://{$storeDomain}/admin/api/{$apiVersion}/products/{$shopifyProductId}.json", [
            'fields' => 'id,title,body_html,status,variants,image',
        ]);

        if (!$response->successful()) {
            Log::warning('Shopify cart product fetch failed.', [
                'shopify_product_id' => $shopifyProductId,
                'status' => $response->status(),
            ]);
            return null;
        }

        $product = $response->json('product');
        return is_array($product) ? $product : null;
    }

    private function mapShopifyVariantToLocalPrices(float $variantPrice, float $compareAtPrice): array
    {
        $variantPrice = max($variantPrice, 0);
        $compareAtPrice = max($compareAtPrice, 0);

        if ($compareAtPrice > 0.00001 && $compareAtPrice > $variantPrice) {
            return [
                'price' => $compareAtPrice,
                'discounted_price' => $variantPrice,
            ];
        }

        return [
            'price' => $variantPrice,
            'discounted_price' => null,
        ];
    }

    private function uniqueSkuFromShopify(string $sku, int $shopifyId): ?string
    {
        $sku = trim($sku);
        if ($sku !== '' && !Product::query()->where('sku', $sku)->exists()) {
            return $sku;
        }

        $fallback = "shopify-{$shopifyId}";
        if (!Product::query()->where('sku', $fallback)->exists()) {
            return $fallback;
        }

        return null;
    }

    /**
     * Remove item from cart
     */
    public function removeItem($request, $cartItemId)
    {
        try {
            $user = authApi();
            $cart = $this->cart->getActiveCart($user->id);

            if (!$cart) {
                return response_api(false, 404, 'Cart not found', []);
            }

            if ($request->clear_all) {
                // Clear all items
                $cart->clear();
            } else {
                // Remove specific item
                $deleted = $cart->items()->where('id', $cartItemId)->delete();

                if (!$deleted) {
                    return response_api(false, 404, 'Cart item not found', empObj());
                }
            }

            // Recalculate cart totals
            $cart->calculateTotals()->save();
            $cart->load('items.product');

            return response_api(true, 200, null, new CartResource($cart));
        } catch (\Exception $e) {
            return response_api(false, 500, $e->getMessage(), []);
        }
    }

    /**
     * Apply coupon to cart
     */
    public function applyCoupon($request)
    {
        try {
            $user = authApi();
            $cart = $this->cart->getActiveCart($user->id);

            if (!$cart) {
                return response_api(false, 404, 'Cart not found', []);
            }

            // In a real app, validate coupon code with your coupon system
            $couponCode = $request->validated()['coupon_code'];
            $discountAmount = 10.00; // Example: fixed discount

            $cart->applyCoupon($couponCode, $discountAmount);
            $cart->load('items.product');

            return response_api(
                true,
                200,
                'Coupon applied successfully',
                new CartResource($cart)
            );
        } catch (\Exception $e) {
            return response_api(false, 500, 'Server error occurred', []);
        }
    }

    /**
     * Remove coupon from cart
     */
    public function removeCoupon()
    {
        try {
            $user = authApi();
            $cart = $this->cart->getActiveCart($user->id);

            if (!$cart) {
                return response_api(false, 404, 'Cart not found', []);
            }

            $cart->removeCoupon();
            $cart->load('items.product');

            return response_api(
                true,
                200,
                'Coupon removed successfully',
                new CartResource($cart)
            );
        } catch (\Exception $e) {
            return response_api(false, 500, 'Server error occurred', []);
        }
    }
}
