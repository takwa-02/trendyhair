<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Users\Home\LookUpRequest;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Repositories\Eloquents\HomeEloquent;
use App\Repositories\Eloquents\SettingEloquent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class HomeController extends Controller
{
    protected $setting, $home;

    public function __construct(HomeEloquent $homeEloquent, SettingEloquent $settingEloquent)
    {
        $this->setting = $settingEloquent;
        $this->home = $homeEloquent;
    }

    public function getLookUps(Request $request)
    {
        return $this->setting->getLookUps($request);
    }

    public function home(Request $request)
    {
        return $this->home->index();
    }

    public function shopifyProductsTest(Request $request)
    {
        try {
            $storeDomain = (string) config('services.shopify.store_domain');
            $adminToken = (string) config('services.shopify.admin_access_token');
            $apiVersion = (string) config('services.shopify.api_version', '2024-10');
            $limit = min(max((int) $request->query('limit', 10), 1), 250);

            if (empty($storeDomain) || empty($adminToken)) {
                return response_api(false, 422, 'Shopify config is missing (store domain or admin token).', empObj());
            }

            $url = "https://{$storeDomain}/admin/api/{$apiVersion}/products.json";
            $response = Http::withHeaders([
                'X-Shopify-Access-Token' => $adminToken,
            ])->get($url, [
                'limit' => $limit,
                'fields' => 'id,title,handle,status,product_type,variants,image',
            ]);

            if (!$response->successful()) {
                Log::error('Shopify products test failed.', [
                    'status' => $response->status(),
                    'body' => $response->json(),
                ]);

                return response_api(false, 500, 'Failed to fetch Shopify products.', [
                    'shopify_status' => $response->status(),
                    'shopify_response' => $response->json(),
                ]);
            }

            $products = collect($response->json('products') ?? []);

            $products = $products->map(function ($product) use ($storeDomain, $apiVersion, $adminToken) {
                $product['collections'] = $this->getShopifyProductCollections(
                    $storeDomain,
                    $apiVersion,
                    $adminToken,
                    (int) ($product['id'] ?? 0)
                );
                return $product;
            })->values();

            return response_api(true, 200, null, [
                'count' => $products->count(),
                'products' => $products,
            ]);
        } catch (\Throwable $e) {
            Log::error('Shopify products test exception.', [
                'message' => $e->getMessage(),
            ]);

            return response_api(false, 500, $e->getMessage(), empObj());
        }
    }

    public function shopifyCollectionsTest(Request $request)
    {
        try {
            $storeDomain = (string) config('services.shopify.store_domain');
            $adminToken = (string) config('services.shopify.admin_access_token');
            $apiVersion = (string) config('services.shopify.api_version', '2024-10');
            $limit = min(max((int) $request->query('limit', 20), 1), 250);

            if (empty($storeDomain) || empty($adminToken)) {
                return response_api(false, 422, 'Shopify config is missing (store domain or admin token).', empObj());
            }

            $headers = [
                'X-Shopify-Access-Token' => $adminToken,
            ];

            $customUrl = "https://{$storeDomain}/admin/api/{$apiVersion}/custom_collections.json";
            $smartUrl = "https://{$storeDomain}/admin/api/{$apiVersion}/smart_collections.json";

            $customResponse = Http::withHeaders($headers)->get($customUrl, [
                'limit' => $limit,
//                'fields' => 'id,title,handle,updated_at,image',
            ]);
            $smartResponse = Http::withHeaders($headers)->get($smartUrl, [
                'limit' => $limit,
//                'fields' => 'id,title,handle,updated_at,image',
            ]);

            if (!$customResponse->successful() || !$smartResponse->successful()) {
                Log::error('Shopify collections test failed.', [
                    'custom_status' => $customResponse->status(),
                    'smart_status' => $smartResponse->status(),
                    'custom_body' => $customResponse->json(),
                    'smart_body' => $smartResponse->json(),
                ]);

                return response_api(false, 500, 'Failed to fetch Shopify collections.', [
                    'custom_status' => $customResponse->status(),
                    'smart_status' => $smartResponse->status(),
                ]);
            }

            $customCollections = collect($customResponse->json('custom_collections') ?? [])
                ->map(function ($item) {
                    $item['type'] = 'custom';
                    return $item;
                })->values();

            $smartCollections = collect($smartResponse->json('smart_collections') ?? [])
                ->map(function ($item) {
                    $item['type'] = 'smart';
                    return $item;
                })->values();

            $collections = $customCollections->concat($smartCollections)->values();

            return response_api(true, 200, null, [
                'count' => $collections->count(),
                'collections' => $collections,
            ]);
        } catch (\Throwable $e) {
            Log::error('Shopify collections test exception.', [
                'message' => $e->getMessage(),
            ]);

            return response_api(false, 500, $e->getMessage(), empObj());
        }
    }

    public function shopifyProductCollectionsTest(int $productId)
    {
        try {
            $storeDomain = (string) config('services.shopify.store_domain');
            $adminToken = (string) config('services.shopify.admin_access_token');
            $apiVersion = (string) config('services.shopify.api_version', '2024-10');

            if (empty($storeDomain) || empty($adminToken)) {
                return response_api(false, 422, 'Shopify config is missing (store domain or admin token).', empObj());
            }

            $collections = $this->getShopifyProductCollections(
                $storeDomain,
                $apiVersion,
                $adminToken,
                $productId
            );

            return response_api(true, 200, null, [
                'product_id' => $productId,
                'collections_count' => count($collections),
                'collections' => $collections,
            ]);
        } catch (\Throwable $e) {
            Log::error('Shopify product collections test exception.', [
                'message' => $e->getMessage(),
                'product_id' => $productId,
            ]);

            return response_api(false, 500, $e->getMessage(), empObj());
        }
    }

    public function syncShopifyCategories(Request $request)
    {
        try {
            $storeDomain = (string) config('services.shopify.store_domain');
            $adminToken = (string) config('services.shopify.admin_access_token');
            $apiVersion = (string) config('services.shopify.api_version', '2024-10');
            $limit = min(max((int) $request->query('limit', 250), 1), 250);

            if (empty($storeDomain) || empty($adminToken)) {
                return response_api(false, 422, 'Shopify config is missing (store domain or admin token).', empObj());
            }

            $headers = ['X-Shopify-Access-Token' => $adminToken];
            $customUrl = "https://{$storeDomain}/admin/api/{$apiVersion}/custom_collections.json";
            $smartUrl = "https://{$storeDomain}/admin/api/{$apiVersion}/smart_collections.json";

            $customResponse = Http::withHeaders($headers)->get($customUrl, [
                'limit' => $limit,
                'fields' => 'id,title,image',
            ]);
            $smartResponse = Http::withHeaders($headers)->get($smartUrl, [
                'limit' => $limit,
                'fields' => 'id,title,image',
            ]);

            if (!$customResponse->successful() || !$smartResponse->successful()) {
                return response_api(false, 500, 'Failed to fetch Shopify collections.', [
                    'custom_status' => $customResponse->status(),
                    'smart_status' => $smartResponse->status(),
                ]);
            }

            $collections = collect($customResponse->json('custom_collections') ?? [])
                ->concat(collect($smartResponse->json('smart_collections') ?? []))
                ->values();

            $addedCategories = 0;
            $addedBrands = 0;
            $skipped = 0;

            foreach ($collections as $collection) {
                $name = trim((string) ($collection['title'] ?? ''));
                $shopifyCollectionId = (int) ($collection['id'] ?? 0);

                if ($name === '' || $shopifyCollectionId === 0) {
                    $skipped++;
                    continue;
                }

                if ($this->isNoiseShopifyCollectionTitle($name)) {
                    $skipped++;
                    continue;
                }

                $isBrandCollection = $this->isBrandCollection(
                    $storeDomain,
                    $apiVersion,
                    $adminToken,
                    $shopifyCollectionId,
                    $name
                );
                $image = data_get($collection, 'image.src');

                if ($isBrandCollection) {
                    $result = $this->syncShopifyCollectionAsBrand($name, is_string($image) ? $image : null);
                    if ($result === 'added') {
                        $addedBrands++;
                    } else {
                        $skipped++;
                    }
                    continue;
                }

                $result = $this->syncShopifyCollectionAsCategory(
                    $shopifyCollectionId,
                    $name,
                    is_string($image) ? $image : null
                );
                if ($result === 'added') {
                    $addedCategories++;
                } else {
                    $skipped++;
                }
            }

            return response_api(true, 200, null, [
                'total_shopify_collections' => $collections->count(),
                'added_categories' => $addedCategories,
                'added_brands' => $addedBrands,
                'skipped_categories' => $skipped,
            ]);
        } catch (\Throwable $e) {
            Log::error('Shopify categories sync exception.', [
                'message' => $e->getMessage(),
            ]);

            return response_api(false, 500, $e->getMessage(), empObj());
        }
    }

    public function syncShopifyProducts(Request $request)
    {
        try {
            $storeDomain = (string) config('services.shopify.store_domain');
            $adminToken = (string) config('services.shopify.admin_access_token');
            $apiVersion = (string) config('services.shopify.api_version', '2024-10');
            $limit = min(max((int) $request->query('limit', 250), 1), 250);
            $deactivateNonShopify = $request->boolean('deactivate_non_shopify', true);

            if (empty($storeDomain) || empty($adminToken)) {
                return response_api(false, 422, 'Shopify config is missing (store domain or admin token).', empObj());
            }

            $deactivatedCount = 0;
            if ($deactivateNonShopify) {
                $deactivatedCount = Product::query()
                    ->whereRaw('NOT (type = ? AND shopify_product_id IS NOT NULL)', ['shopify'])
                    ->update(['is_active' => false]);
            }

            $fetchResult = $this->fetchAllShopifyProductsFromApi($storeDomain, $apiVersion, $adminToken, $limit);
            if (!$fetchResult['ok']) {
                return response_api(false, 500, $fetchResult['message'] ?? 'Failed to fetch Shopify products.', $fetchResult['error'] ?? empObj());
            }

            $products = $fetchResult['products'];
            $pagesFetched = $fetchResult['pages_fetched'] ?? 1;
            $added = 0;
            $updated = 0;
            $skipped = 0;

            foreach ($products as $shopifyProduct) {
                $shopifyProductId = (int) ($shopifyProduct['id'] ?? 0);
                $name = trim((string) ($shopifyProduct['title'] ?? ''));

                if ($shopifyProductId === 0 || $name === '') {
                    $skipped++;
                    continue;
                }

                $variant = collect($shopifyProduct['variants'] ?? [])->first();
                $price = (float) ($variant['price'] ?? 0);
                $compareAtPrice = (float) ($variant['compare_at_price'] ?? 0);
                $sku = trim((string) ($variant['sku'] ?? ''));
                $quantity = (int) ($variant['inventory_quantity'] ?? 0);
                $mainImage = data_get($shopifyProduct, 'image.src');
                $vendor = trim((string) ($shopifyProduct['vendor'] ?? ''));
                $productType = trim((string) ($shopifyProduct['product_type'] ?? ''));
                $isActive = (string) ($shopifyProduct['status'] ?? 'active') === 'active';
                $description = trim(strip_tags((string) ($shopifyProduct['body_html'] ?? '')));

                $categoryId = $this->resolveCategoryIdForShopifyProduct(
                    $storeDomain,
                    $apiVersion,
                    $adminToken,
                    $shopifyProductId,
                    $productType,
                    $vendor
                );
                $brandId = $this->resolveBrandIdForShopifyProduct($vendor);

                $prices = $this->mapShopifyVariantToLocalPrices($price, $compareAtPrice);

                $product = Product::query()->where('shopify_product_id', $shopifyProductId)->first();
                $payload = [
                    'sku' => $this->syncSkuValue($sku, null),
                    'main_image' => is_string($mainImage) ? $mainImage : null,
                    'price' => $prices['price'],
                    'discounted_price' => $prices['discounted_price'],
                    'quantity' => max($quantity, 0),
                    'brand_id' => $brandId,
                    'category_id' => $categoryId,
                    'is_active' => $isActive,
                    'is_recently' => false,
                    'type' => 'shopify',
                    'shopify_product_id' => $shopifyProductId,
                ];

                if ($product) {
                    $payload['sku'] = $this->syncSkuValue($sku, $product->id, $product->sku);
                    $product->update($payload);
                    $this->upsertProductTranslations($product, $name, $description);
                    $updated++;
                    continue;
                }

                $existingByName = Product::query()
                    ->whereHas('translations', function ($q) use ($name) {
                        $q->whereRaw('LOWER(name) = ?', [mb_strtolower($name)]);
                    })
                    ->first();

                if ($existingByName) {
                    $existingByName->update([
                        'sku' => $this->syncSkuValue($sku, $existingByName->id, $existingByName->sku),
                        'main_image' => is_string($mainImage) ? $mainImage : $existingByName->main_image,
                        'price' => $prices['price'],
                        'discounted_price' => $prices['discounted_price'],
                        'quantity' => max($quantity, 0),
                        'type' => 'shopify',
                        'shopify_product_id' => $shopifyProductId,
                        'brand_id' => $brandId ?? $existingByName->brand_id,
                        'category_id' => $categoryId ?? $existingByName->category_id,
                        'is_active' => $isActive,
                        'is_recently' => false,
                    ]);

                    $this->upsertProductTranslations($existingByName, $name, $description);

                    $this->syncProductImages($existingByName, $shopifyProduct['images'] ?? []);
                    $updated++;
                    continue;
                }

                // SKU is unique in DB; if a product already has this SKU, update it instead of creating.
                if ($sku !== '') {
                    $existingBySku = Product::query()->where('sku', $sku)->first();
                    if ($existingBySku) {
                        $existingBySku->update([
                            'main_image' => is_string($mainImage) ? $mainImage : $existingBySku->main_image,
                            'price' => $prices['price'],
                            'discounted_price' => $prices['discounted_price'],
                            'quantity' => max($quantity, 0),
                            'brand_id' => $brandId ?? $existingBySku->brand_id,
                            'category_id' => $categoryId ?? $existingBySku->category_id,
                            'is_active' => $isActive,
                            'is_recently' => false,
                            'type' => 'shopify',
                            'shopify_product_id' => $shopifyProductId,
                        ]);

                        $this->upsertProductTranslations($existingBySku, $name, $description);

                        $this->syncProductImages($existingBySku, $shopifyProduct['images'] ?? []);
                        $updated++;
                        continue;
                    }
                }

                $createdProduct = Product::query()->create($payload);
                $this->upsertProductTranslations($createdProduct, $name, $description);
                $this->syncProductImages($createdProduct, $shopifyProduct['images'] ?? []);

                $added++;
            }

            return response_api(true, 200, null, [
                'deactivated_non_shopify' => $deactivateNonShopify ? $deactivatedCount : 0,
                'shopify_api_pages' => $pagesFetched,
                'total_shopify_products' => $products->count(),
                'added_products' => $added,
                'updated_products' => $updated,
                'skipped_products' => $skipped,
            ]);
        } catch (\Throwable $e) {
            Log::error('Shopify products sync exception.', [
                'message' => $e->getMessage(),
            ]);

            return response_api(false, 500, $e->getMessage(), empObj());
        }
    }

    /**
     * Fetches all products from the Shopify Admin REST API using Link rel="next" pagination.
     * Without this, only the first page (up to limit, max 250) was synced, so many products
     * (e.g. in "شامبو وبلسم") never appeared or stayed outdated/inactive.
     */
    private function fetchAllShopifyProductsFromApi(
        string $storeDomain,
        string $apiVersion,
        string $adminToken,
        int $perPage
    ): array {
        $perPage = min(max($perPage, 1), 250);
        $headers = [
            'X-Shopify-Access-Token' => $adminToken,
        ];
        $fields = 'id,title,body_html,vendor,product_type,status,variants,image,images';
        $url = "https://{$storeDomain}/admin/api/{$apiVersion}/products.json";
        $query = [
            'limit' => $perPage,
            'fields' => $fields,
        ];

        $all = collect();
        $pages = 0;
        $maxPages = 1000;
        $nextUrl = $url;
        $useQuery = true;

        while ($pages < $maxPages) {
            $pages++;
            $response = $useQuery
                ? Http::withHeaders($headers)->get($nextUrl, $query)
                : Http::withHeaders($headers)->get($nextUrl);

            if (!$response->successful()) {
                return [
                    'ok' => false,
                    'message' => 'Failed to fetch Shopify products.',
                    'error' => [
                        'shopify_status' => $response->status(),
                        'shopify_response' => $response->json(),
                    ],
                ];
            }

            $batch = $response->json('products') ?? [];
            if (is_array($batch) && $batch !== []) {
                $all = $all->merge($batch);
            }

            $next = $this->parseShopifyLinkHeaderRel($response->header('Link'), 'next');
            if ($next === null) {
                break;
            }
            $nextUrl = $next;
            $useQuery = false;
        }

        return [
            'ok' => true,
            'products' => $all,
            'pages_fetched' => $pages,
        ];
    }

    private function parseShopifyLinkHeaderRel(?string $linkHeader, string $relName): ?string
    {
        if ($linkHeader === null || $linkHeader === '') {
            return null;
        }

        $parts = explode(',', $linkHeader);
        $relPattern = preg_quote($relName, '/');
        foreach ($parts as $part) {
            if (preg_match('/<([^>]+)>\s*;\s*rel="?'.$relPattern.'"?/i', trim($part), $m)) {
                return $m[1];
            }
        }

        return null;
    }

    private function normalizeComparableName(string $value): string
    {
        $value = Str::lower(trim($value));
        $value = preg_replace('/\s+/u', ' ', $value) ?? $value;
        return Str::of($value)->replaceMatches('/[^a-z0-9\p{Arabic}\s]/u', '')->trim()->value();
    }

    private function normalizeCompactName(string $value): string
    {
        return str_replace(' ', '', $this->normalizeComparableName($value));
    }

    private function syncProductImages(Product $product, array $images): void
    {
        if (empty($images)) {
            return;
        }

        $imageSources = collect($images)
            ->pluck('src')
            ->filter(fn($src) => is_string($src) && trim($src) !== '')
            ->map(fn($src) => trim($src))
            ->unique()
            ->values();

        foreach ($imageSources as $src) {
            ProductImage::query()->firstOrCreate([
                'product_id' => $product->id,
                'image' => $src,
            ]);
        }
    }

    private function upsertCategoryTranslations(Category $category, string $name): void
    {
        foreach (['ar', 'en'] as $language) {
            $category->translations()->updateOrCreate(
                ['language' => $language],
                ['name' => $name]
            );
        }
    }

    private function upsertProductTranslations(Product $product, string $name, string $description): void
    {
        $descriptionValue = $description !== '' ? $description : null;

        foreach (['ar', 'en'] as $language) {
            $product->translations()->updateOrCreate(
                ['language' => $language],
                [
                    'name' => $name,
                    'description' => $descriptionValue,
                ]
            );
        }
    }

    private function upsertBrandTranslations(Brand $brand, string $name): void
    {
        foreach (['ar', 'en'] as $language) {
            $brand->translations()->updateOrCreate(
                ['language' => $language],
                ['name' => $name]
            );
        }
    }

    private function syncShopifyCollectionAsCategory(int $shopifyCollectionId, string $name, ?string $image): string
    {
        $existingByShopifyId = Category::query()
            ->withTrashed()
            ->where('shopify_collection_id', $shopifyCollectionId)
            ->first();

        if ($existingByShopifyId) {
            if ($existingByShopifyId->trashed()) {
                $existingByShopifyId->restore();
            }
            $existingByShopifyId->update([
                'image' => $image ?? $existingByShopifyId->image,
                'type' => 'shopify',
                'is_active' => true,
            ]);
            $this->upsertCategoryTranslations($existingByShopifyId, $name);
            return 'skipped';
        }

        $existingSimilar = $this->findCategoryBySimilarName($name);
        if ($existingSimilar) {
            return 'skipped';
        }

        $category = Category::query()->create([
            'image' => $image,
            'position' => 1,
            'type' => 'shopify',
            'shopify_collection_id' => $shopifyCollectionId,
            'is_active' => true,
        ]);

        $this->upsertCategoryTranslations($category, $name);
        return 'added';
    }

    private function syncShopifyCollectionAsBrand(string $name, ?string $image): string
    {
        $existingByVendor = Brand::query()->withTrashed()->where('shopify_vendor', $name)->first();
        if ($existingByVendor) {
            if ($existingByVendor->trashed()) {
                $existingByVendor->restore();
            }
            $existingByVendor->update([
                'image' => $image ?? $existingByVendor->image,
                'type' => 'shopify',
                'is_active' => true,
            ]);
            $this->upsertBrandTranslations($existingByVendor, $name);
            return 'skipped';
        }

        $existingSimilar = $this->findBrandBySimilarName($name);
        if ($existingSimilar) {
            return 'skipped';
        }

        $brand = Brand::query()->create([
            'image' => $image,
            'position' => 1,
            'type' => 'shopify',
            'shopify_vendor' => $name,
            'is_active' => true,
        ]);

        $this->upsertBrandTranslations($brand, $name);
        return 'added';
    }

    private function resolveCategoryIdForShopifyProduct(
        string $storeDomain,
        string $apiVersion,
        string $adminToken,
        int $shopifyProductId,
        string $productType,
        string $vendor = ''
    ): ?int {
        if ($productType !== '') {
            $category = $this->findCategoryByName($productType);
            if ($category) {
                return $category->id;
            }
            $hintedCategoryId = $this->findCategoryIdByProductTypeHints($productType);
            if ($hintedCategoryId !== null) {
                return $hintedCategoryId;
            }
        }

        $collections = $this->getShopifyProductCollections($storeDomain, $apiVersion, $adminToken, $shopifyProductId);
        $vendor = trim($vendor);
        $bestId = null;
        $bestScore = PHP_INT_MIN;

        foreach ($collections as $collection) {
            $collectionName = trim((string) data_get($collection, 'title', ''));
            if ($collectionName === '') {
                continue;
            }

            if ($vendor !== '' && $this->normalizeCompactName($collectionName) === $this->normalizeCompactName($vendor)) {
                continue;
            }
            if ($this->isNoiseShopifyCollectionTitle($collectionName)) {
                continue;
            }

            $category = $this->findCategoryByName($collectionName);
            if (!$category) {
                continue;
            }
            $score = $this->scoreShopifyCollectionForLocalCategory($collectionName);
            if ($score > $bestScore) {
                $bestScore = $score;
                $bestId = $category->id;
            }
        }

        return $bestId;
    }

    /**
     * e.g. Shopify product type "Conditioner - بلسم" should map to a local category whose name contains "بلسم" / "شامبو" when the full string does not match.
     */
    private function findCategoryIdByProductTypeHints(string $productType): ?int
    {
        $productType = trim($productType);
        if ($productType === '') {
            return null;
        }
        $ptLower = mb_strtolower($productType);
        $hints = [
            'شامبو وبلسم',
            'shampoo and conditioner',
            'بلسم',
            'شامبو',
            'conditioner',
            'shampoo',
            'treatment',
            'ماسك',
            'mask',
            'oil',
            'زيت',
            'serum',
            'مصل',
        ];
        foreach ($hints as $hint) {
            if (mb_stripos($ptLower, mb_strtolower($hint)) === false) {
                continue;
            }
            $escaped = str_replace(['%', '_'], ['\%', '\_'], $hint);
            $cat = Category::query()
                ->whereHas('translations', function ($q) use ($escaped) {
                    $q->where('name', 'like', '%' . $escaped . '%');
                })
                ->orderBy('id')
                ->first();
            if ($cat) {
                return $cat->id;
            }
        }
        return null;
    }

    /**
     * Marketing / brand-banner collection titles in Shopify (not real shop categories like "Shampoo and conditioner").
     */
    private function isPromotionalShopifyCollectionTitle(string $name): bool
    {
        $n = mb_strtolower($name);
        $cues = [
            'انقر هنا', 'للمزيد', 'هنا للمزيد', 'المزيد', 'اضغط', 'اضغط هنا', 'تسوق', 'عرض', 'click here', 'read more', 'see more', 'shop now', 'learn more', 'view all', 'for more',
        ];
        foreach ($cues as $cue) {
            if (mb_strpos($n, $cue) !== false) {
                return true;
            }
        }
        if (preg_match('/\((?:\s*click\s*here|انقر|مزيد|more|see\s*more)[^)]*\)/iu', $name)) {
            return true;
        }
        return false;
    }

    private function isNoiseShopifyCollectionTitle(string $name): bool
    {
        return $this->isPromotionalShopifyCollectionTitle($name);
    }

    private function scoreShopifyCollectionForLocalCategory(string $collectionName): int
    {
        if ($this->isNoiseShopifyCollectionTitle($collectionName)) {
            return -1000;
        }
        $n = mb_strtolower($collectionName);
        $score = 0;
        $categoryHints = [
            'شامبو', 'بلسم', 'ماسك', 'عناية', 'shampoo', 'conditioner', 'mask', 'hair', 'treatment', 'oil', 'زيت', 'تصفيف',
        ];
        foreach ($categoryHints as $h) {
            if (mb_strpos($n, $h) !== false) {
                $score += 12;
            }
        }
        $len = mb_strlen($collectionName);
        if ($len >= 6 && $len <= 40) {
            $score += 5;
        }
        if ($len > 50) {
            $score -= 8;
        }
        if (str_contains($collectionName, '(') && $this->isPromotionalShopifyCollectionTitle($collectionName)) {
            $score -= 20;
        }
        return $score;
    }

    /**
     * Align Shopify variant prices with local schema used by {@see \App\Http\Resources\ProductResource}:
     * - price = list / before discount
     * - discounted_price = current sale (lower) when on sale, else null
     *
     * Shopify: price = current selling, compare_at_price = strikethrough "was" price.
     */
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

    /**
     * `products.sku` is unique. If Shopify SKU is already on another row, do not move it
     * (keeps this row's $fallbackSku) or for new rows returns null to avoid a duplicate.
     */
    private function syncSkuValue(string $sku, ?int $forProductId, $fallbackSku = null): ?string
    {
        $sku = trim($sku);
        if ($sku === '') {
            return null;
        }

        $q = Product::query()->where('sku', $sku);
        if ($forProductId !== null) {
            $q->where('id', '!=', $forProductId);
        }

        if ($q->exists()) {
            return $forProductId !== null ? $fallbackSku : null;
        }

        return $sku;
    }

    private function findCategoryByName(string $name): ?Category
    {
        $normalizedName = $this->normalizeComparableName($name);
        $compactName = $this->normalizeCompactName($name);

        return Category::query()
            ->with('translations:id,category_id,name')
            ->get()
            ->first(function (Category $category) use ($normalizedName, $compactName) {
                foreach ($category->translations as $translation) {
                    $translatedName = (string) $translation->name;
                    if ($this->normalizeComparableName($translatedName) === $normalizedName) {
                        return true;
                    }

                    if ($this->normalizeCompactName($translatedName) === $compactName) {
                        return true;
                    }
                }

                return false;
            });
    }

    private function findCategoryBySimilarName(string $name): ?Category
    {
        $nameLike = '%' . str_replace(['%', '_'], ['\%', '\_'], $name) . '%';
        $existingSimilar = Category::query()
            ->whereHas('translations', function ($q) use ($name, $nameLike) {
                $q->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
                    ->orWhereRaw('LOWER(name) LIKE ?', [mb_strtolower($nameLike)])
                    ->orWhereRaw('? LIKE CONCAT("%", LOWER(name), "%")', [mb_strtolower($name)]);
            })
            ->first();

        if ($existingSimilar) {
            return $existingSimilar;
        }

        $normalizedIncoming = $this->normalizeComparableName($name);
        return Category::query()
            ->with('translations:id,category_id,name')
            ->get()
            ->first(function (Category $category) use ($normalizedIncoming) {
                foreach ($category->translations as $translation) {
                    $normalizedExisting = $this->normalizeComparableName((string) $translation->name);
                    similar_text($normalizedIncoming, $normalizedExisting, $percent);
                    if ($percent >= 88) {
                        return true;
                    }
                }
                return false;
            });
    }

    private function findBrandByName(string $name): ?Brand
    {
        $normalizedName = $this->normalizeComparableName($name);
        $compactName = $this->normalizeCompactName($name);

        return Brand::query()
            ->with('translations:id,brand_id,name')
            ->get()
            ->first(function (Brand $brand) use ($normalizedName, $compactName) {
                foreach ($brand->translations as $translation) {
                    $translatedName = (string) $translation->name;
                    if ($this->normalizeComparableName($translatedName) === $normalizedName) {
                        return true;
                    }

                    if ($this->normalizeCompactName($translatedName) === $compactName) {
                        return true;
                    }
                }

                return false;
            });
    }

    private function findBrandBySimilarName(string $name): ?Brand
    {
        $nameLike = '%' . str_replace(['%', '_'], ['\%', '\_'], $name) . '%';
        $existingSimilar = Brand::query()
            ->whereHas('translations', function ($q) use ($name, $nameLike) {
                $q->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
                    ->orWhereRaw('LOWER(name) LIKE ?', [mb_strtolower($nameLike)])
                    ->orWhereRaw('? LIKE CONCAT("%", LOWER(name), "%")', [mb_strtolower($name)]);
            })
            ->first();

        if ($existingSimilar) {
            return $existingSimilar;
        }

        $normalizedIncoming = $this->normalizeComparableName($name);
        return Brand::query()
            ->with('translations:id,brand_id,name')
            ->get()
            ->first(function (Brand $brand) use ($normalizedIncoming) {
                foreach ($brand->translations as $translation) {
                    $normalizedExisting = $this->normalizeComparableName((string) $translation->name);
                    similar_text($normalizedIncoming, $normalizedExisting, $percent);
                    if ($percent >= 88) {
                        return true;
                    }
                }
                return false;
            });
    }

    private function resolveBrandIdForShopifyProduct(string $vendor): ?int
    {
        $vendor = trim($vendor);
        if ($vendor === '') {
            return null;
        }

        $existingByVendor = Brand::query()->withTrashed()->where('shopify_vendor', $vendor)->first();
        if ($existingByVendor) {
            if ($existingByVendor->trashed()) {
                $existingByVendor->restore();
            }
            $existingByVendor->update([
                'type' => 'shopify',
                'is_active' => true,
            ]);
            return $existingByVendor->id;
        }

        $existingByName = $this->findBrandByName($vendor);
        if ($existingByName) {
            $existingByName->update([
                'type' => $existingByName->type ?? 'shopify',
                'shopify_vendor' => $existingByName->shopify_vendor ?? $vendor,
                'is_active' => true,
            ]);
            $this->upsertBrandTranslations($existingByName, $vendor);
            return $existingByName->id;
        }

        $brand = Brand::query()->create([
            'image' => null,
            'position' => 1,
            'type' => 'shopify',
            'shopify_vendor' => $vendor,
            'is_active' => true,
        ]);
        $this->upsertBrandTranslations($brand, $vendor);

        return $brand->id;
    }

    private function isBrandCollection(
        string $storeDomain,
        string $apiVersion,
        string $adminToken,
        int $shopifyCollectionId,
        string $collectionName
    ): bool {
        if ($shopifyCollectionId <= 0 || $collectionName === '') {
            return false;
        }

        $headers = ['X-Shopify-Access-Token' => $adminToken];
        $collectsResponse = Http::withHeaders($headers)->get(
            "https://{$storeDomain}/admin/api/{$apiVersion}/collects.json",
            [
                'collection_id' => $shopifyCollectionId,
                'limit' => 50,
                'fields' => 'product_id',
            ]
        );

        if (!$collectsResponse->successful()) {
            return false;
        }

        $productIds = collect($collectsResponse->json('collects') ?? [])
            ->pluck('product_id')
            ->filter()
            ->map(fn($id) => (int) $id)
            ->unique()
            ->values();

        if ($productIds->isEmpty()) {
            return false;
        }

        $productsResponse = Http::withHeaders($headers)->get(
            "https://{$storeDomain}/admin/api/{$apiVersion}/products.json",
            [
                'ids' => $productIds->implode(','),
                'limit' => 50,
                'fields' => 'vendor',
            ]
        );

        if (!$productsResponse->successful()) {
            return false;
        }

        $vendors = collect($productsResponse->json('products') ?? [])
            ->pluck('vendor')
            ->filter(fn($vendor) => is_string($vendor) && trim($vendor) !== '')
            ->map(fn($vendor) => trim((string) $vendor))
            ->unique()
            ->values();

        if ($vendors->count() !== 1) {
            return false;
        }

        $singleVendor = (string) $vendors->first();
        return $this->normalizeCompactName($singleVendor) === $this->normalizeCompactName($collectionName);
    }

    private function getShopifyProductCollections(string $storeDomain, string $apiVersion, string $adminToken, int $productId): array
    {
        if ($productId <= 0) {
            return [];
        }

        $headers = ['X-Shopify-Access-Token' => $adminToken];

        $collectsUrl = "https://{$storeDomain}/admin/api/{$apiVersion}/collects.json";
        $collectsResponse = Http::withHeaders($headers)->get($collectsUrl, [
            'product_id' => $productId,
            'limit' => 250,
            'fields' => 'collection_id',
        ]);

        if (!$collectsResponse->successful()) {
            return $this->getShopifyProductCollectionsViaGraphQl($storeDomain, $apiVersion, $adminToken, $productId);
        }

        $collectionIds = collect($collectsResponse->json('collects') ?? [])
            ->pluck('collection_id')
            ->filter()
            ->map(fn($id) => (int) $id)
            ->unique()
            ->values();

        if ($collectionIds->isEmpty()) {
            return $this->getShopifyProductCollectionsViaGraphQl($storeDomain, $apiVersion, $adminToken, $productId);
        }

        $customCollections = Http::withHeaders($headers)->get(
            "https://{$storeDomain}/admin/api/{$apiVersion}/custom_collections.json",
            [
                'ids' => $collectionIds->implode(','),
                'limit' => 250,
                'fields' => 'id,title,handle,image',
            ]
        );

        $smartCollections = Http::withHeaders($headers)->get(
            "https://{$storeDomain}/admin/api/{$apiVersion}/smart_collections.json",
            [
                'ids' => $collectionIds->implode(','),
                'limit' => 250,
                'fields' => 'id,title,handle,image',
            ]
        );

        $custom = collect($customCollections->json('custom_collections') ?? [])->map(function ($collection) {
            $collection['collection_type'] = 'custom';
            return $collection;
        });
        $smart = collect($smartCollections->json('smart_collections') ?? [])->map(function ($collection) {
            $collection['collection_type'] = 'smart';
            return $collection;
        });

        $collections = $custom->concat($smart)->values()->all();

        if (empty($collections)) {
            return $this->getShopifyProductCollectionsViaGraphQl($storeDomain, $apiVersion, $adminToken, $productId);
        }

        return $collections;
    }

    private function getShopifyProductCollectionsViaGraphQl(string $storeDomain, string $apiVersion, string $adminToken, int $productId): array
    {
        $url = "https://{$storeDomain}/admin/api/{$apiVersion}/graphql.json";
        $query = <<<'GQL'
query ProductCollections($id: ID!) {
  product(id: $id) {
    collections(first: 50) {
      nodes {
        id
        title
        handle
        image {
          url
        }
      }
    }
  }
}
GQL;

        $response = Http::withHeaders([
            'X-Shopify-Access-Token' => $adminToken,
            'Content-Type' => 'application/json',
        ])->post($url, [
            'query' => $query,
            'variables' => [
                'id' => "gid://shopify/Product/{$productId}",
            ],
        ]);

        if (!$response->successful()) {
            return [];
        }

        $nodes = data_get($response->json(), 'data.product.collections.nodes', []);
        if (!is_array($nodes)) {
            return [];
        }

        return collect($nodes)->map(function ($node) {
            $graphqlId = (string) data_get($node, 'id', '');
            $numericId = (int) Str::afterLast($graphqlId, '/');

            return [
                'id' => $numericId > 0 ? $numericId : null,
                'title' => data_get($node, 'title'),
                'handle' => data_get($node, 'handle'),
                'image' => [
                    'src' => data_get($node, 'image.url'),
                ],
                'collection_type' => 'graphql',
            ];
        })->filter(fn($collection) => !empty($collection['title']))->values()->all();
    }
}
