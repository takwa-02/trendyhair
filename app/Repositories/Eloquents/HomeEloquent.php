<?php

namespace App\Repositories\Eloquents;

use App\Http\Resources\BannerResource;
use App\Http\Resources\BrandResource;
use App\Http\Resources\PackageResource;
use App\Http\Resources\ProductListResource;
use App\Models\Banner;
use App\Models\Brand;
use App\Models\Package;
use App\Models\Product;
use App\Models\User;
use App\Repositories\Uploader;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class HomeEloquent extends Uploader
{

    protected $user;

    public function __construct(User $user)
    {
        $this->user = $user;
    }

    public function index()
    {
        try {
            $banners = Banner::where('is_active', 1)->orderBy('position')->get();
            $brands = Brand::where('is_active', 1)->orderBy('position')->get();
            $products = collect($this->fetchRecentShopifyProducts(10));
            $packages = Package::where('is_active', 1)
                ->orderBy('created_at', 'desc')
                ->limit(8)
                ->with(['products' => function ($q) {
                    $q->with(Product::withForApiListResource());
                }])
                ->get();
            $data = [
                'banners' => BannerResource::collection($banners),
                'brands' => BrandResource::collection($brands),
                'products_recently' => $products,
                'packages' => PackageResource::collection($packages),
            ];
            return response_api(true, 200, null, $data);
        } catch (\Exception $e) {
            return response_api(false, 500, $e->getMessage(), []);
        }
    }

    private function fetchRecentShopifyProducts(int $limit = 10): array
    {
        $storeDomain = (string) config('services.shopify.store_domain');
        $adminToken = (string) config('services.shopify.admin_access_token');
        $apiVersion = (string) config('services.shopify.api_version', '2024-10');
        if ($storeDomain === '' || $adminToken === '') {
            return [];
        }

        $response = Http::withHeaders([
            'X-Shopify-Access-Token' => $adminToken,
        ])->get("https://{$storeDomain}/admin/api/{$apiVersion}/products.json", [
            'limit' => max(10, $limit),
            'fields' => 'id,title,status,variants,image,vendor,product_type,created_at',
            'order' => 'created_at desc',
        ]);

        if (!$response->successful()) {
            Log::error('Failed to fetch recent Shopify products for home.', [
                'status' => $response->status(),
            ]);
            return [];
        }

        return collect($response->json('products') ?? [])
            ->filter(fn($product) => mb_strtolower((string) data_get($product, 'status', 'active')) === 'active')
            ->sortByDesc(fn($product) => (string) data_get($product, 'created_at', ''))
            ->take($limit)
            ->map(function ($product) {
                $variant = (array) data_get($product, 'variants.0', []);
                $price = (float) ($variant['price'] ?? 0);
                $compareAt = (float) ($variant['compare_at_price'] ?? 0);
                $quantity = (int) ($variant['inventory_quantity'] ?? 0);
                $hasDiscount = $compareAt > 0.00001 && $compareAt > $price;

                return [
                    'id' => (int) ($product['id'] ?? 0),
                    'name' => (string) ($product['title'] ?? ''),
                    'sku' => (string) ($variant['sku'] ?? ''),
                    'main_image' => (string) data_get($product, 'image.src', ''),
                    'price' => $hasDiscount ? $compareAt : $price,
                    'discounted_price' => $hasDiscount ? $price : null,
                    'current_price' => $price,
                    'has_discount' => $hasDiscount,
                    'quantity' => $quantity,
                    'in_stock' => $quantity > 0,
                    'stock_status' => $quantity > 0 ? 'In Stock' : 'Out of Stock',
                    'brand' => [
                        'id' => null,
                        'name' => (string) ($product['vendor'] ?? ''),
                    ],
                    'category' => [
                        'id' => null,
                        'name' => (string) ($product['product_type'] ?? ''),
                    ],
                    'is_favorite' => false,
                    'is_active' => true,
                    'is_recently' => true,
                ];
            })
            ->values()
            ->all();
    }
}
