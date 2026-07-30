<?php

namespace App\Repositories\Eloquents;

use App\Http\Resources\ProductDashResource;
use App\Http\Resources\ProductListResource;
use App\Http\Resources\ProductResource;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Favorite;
use App\Models\Product;
use App\Models\ProductImage;
use App\Repositories\Uploader;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ProductEloquent extends Uploader
{

    protected $product;

    public function __construct(Product $product)
    {
        $this->product = $product;
    }

    public function anyData($request)
    {
        try {
            $page_size = isset($request['page_size']) ? (int) $request['page_size'] : max_pagination();
            $page_size = $page_size > 0 ? $page_size : max_pagination();
            $current_page = isset($request['page_number']) ? (int) $request['page_number'] : 1;
            $current_page = $current_page > 0 ? $current_page : 1;
            $categoryId = isset($request['category_id']) && $request['category_id'] !== '' ? (int) $request['category_id'] : null;
            $brandId = isset($request['brand_id']) && $request['brand_id'] !== '' ? (int) $request['brand_id'] : null;

            $shopifyProducts = $this->fetchAllShopifyProductsFromApi(250);

            [$filterCategoryId, $collectionProductIds] = $this->resolveDashboardCategoryFilters($categoryId);

            $filtered = $this->filterShopifyProducts(
                $shopifyProducts,
                '',
                $filterCategoryId,
                $brandId,
                null,
                $collectionProductIds
            );

            $count = $filtered->count();
            $page_count = max((int) ceil($count / $page_size), 1);
            $current_page = min($current_page, $page_count);
            $skip = ($current_page - 1) * $page_size;
            $products = $filtered->slice($skip, $page_size)->values()->map(function (array $shopifyProduct) {
                return $this->mapShopifyProductForDashboardList($shopifyProduct);
            })->values();

            $data = [
                'data' => $products,
                'filters' => [
                    'category_id' => $categoryId,
                    'brand_id' => $brandId,
                ],
                'pagination' => [
                    'current_page' => intval($current_page),
                    'total_pages' => $page_count,
                    'total_items' => $count,
                    'page_size' => intval($page_size),
                ]
            ];
            return response_api(true, 200, null, $data);
        } catch (\Exception $e) {
            return response_api(false, 500, $e->getMessage(), []);
        }
    }

    public function showDash($id)
    {
        try {
            $product = $this->fetchShopifyProductById((int) $id);
            if (!$product) {
                return response_api(false, 404, null, empObj());
            }

            return response_api(true, 200, null, $this->mapShopifyProductForDashboardShow($product));
        } catch (\Exception $e) {
            return response_api(false, 500, $e->getMessage(), []);
        }
    }

    public function create($request)
    {
        DB::beginTransaction();
        try {
            $product = $this->product->create([
                'price' => $request->price,
                'discounted_price' => $request->discounted_price ?? null,
                'quantity' => $request->quantity ?? 1000000,
                'brand_id' => $request->brand_id,
                'category_id' => $request->category_id,
                'is_active' => $request->is_active,
                'is_recently' => $request->is_recently,
            ]);

            if (isset($request->main_image)) {
                $product->update([
                    'main_image' => $this->storeImage('products', 'main_image'),
                ]);
            }

            foreach (($request->translations ?? []) as $translation) {
                $product->translations()->create([
                    'language' => $translation['language'],
                    'name' => $translation['name'],
                    'description' => $translation['description'],
                ]);
            }

            if (isset($request->images)) {
                foreach ($request->images as $image) {
                    $path = $this->storeImage('products', $image, true);
                    ProductImage::create([
                        'image' => $path,
                        'product_id' => $product->id
                    ]);
                }
            }

            DB::commit();

            return response_api(true, 200, __('app.success'),  new ProductDashResource($product));
        } catch (Exception $ex) {
            DB::rollBack();
            return response_api(false, 422, null, $ex);
        }
    }

    public function update($request, $id)
    {
        DB::beginTransaction();
        try {
            $product = $this->product->find($id);

            if (!$product) {
                return response_api(false, 404, null, empObj());
            }

            $product->update([
                'price' => $request->price,
                'discounted_price' => $request->discounted_price ?? null,
                'quantity' => $request->quantity ?? 1000000,
                'brand_id' => $request->brand_id,
                'category_id' => $request->category_id,
                'is_active' => $request->is_active,
                'is_recently' => $request->is_recently,
            ]);

            if (isset($request->main_image)) {
                $product->update([
                    'main_image' => $this->storeImage('products', 'main_image'),
                ]);
            }

            foreach (($request->translations ?? []) as $translation) {
                $product->translations()->updateOrCreate(
                    ['language' => $translation['language']],
                    [
                        'name' => $translation['name'],
                        'description' => $translation['description'],
                    ]
                );
            }

            if (isset($request->removed_images) && !empty($request->removed_images)) {
                $removedIds = explode(',', $request->removed_images);
                ProductImage::whereIn('id', $removedIds)->delete();
            }

            if (isset($request->images)) {
                foreach ($request->images as $image) {
                    $path = $this->storeImage('products', $image, true);
                    ProductImage::create([
                        'image' => $path,
                        'product_id' => $product->id
                    ]);
                }
            }

            DB::commit();

            return response_api(true, 200, __('app.success'),  new ProductDashResource($product));
        } catch (Exception $ex) {
            DB::rollBack();
            return response_api(false, 422, null, $ex);
        }
    }

    function delete($id)
    {
        $product = $this->product->find($id);

        if (!$product) {
            return response_api(false, 404, null, empObj());
        }
        try {
            $product->delete();
            return response_api(true, 200, null, empObj());
        } catch (QueryException $e) {
            return response_api(false, 500, "Error deleting product", "Error deleting product");
        }
    }


    public function index($request)
    {
        try {
            $page_size = isset($request['page_size']) ? (int) $request['page_size'] : max_pagination();
            $page_size = $page_size > 0 ? $page_size : max_pagination();
            $current_page = isset($request['page_number']) ? (int) $request['page_number'] : 1;
            $current_page = $current_page > 0 ? $current_page : 1;

            $rawKeyword = $request->input('keyword', $request->input('search', ''));
            $keyword = is_string($rawKeyword) ? trim($rawKeyword) : '';
            $recentOnly = $request->boolean('is_recently');
            $shopifyCategoryId = (int) $request->input('category_id', $request->input('id', 0));
            $collectionProductIds = $shopifyCategoryId > 0
                ? $this->fetchShopifyProductIdsForCollection($shopifyCategoryId)
                : null;

            $shopifyProducts = $this->fetchAllShopifyProductsFromApi(250);
            $filtered = $this->filterShopifyProducts(
                $shopifyProducts,
                $keyword,
                null,
                null,
                $recentOnly ? true : null,
                $collectionProductIds
            );

            if ($recentOnly) {
                // Keep "وصل حديثاً" behavior: show latest 10 products.
                $filtered = $filtered
                    ->sortByDesc(fn($product) => (string) data_get($product, 'created_at', ''))
                    ->take(10)
                    ->values();
                $page_size = 10;
                $current_page = 1;
            }

            $count = $filtered->count();
            $page_count = max((int) ceil($count / $page_size), 1);
            $current_page = min($current_page, $page_count);
            $skip = ($current_page - 1) * $page_size;
            $products = $filtered->slice($skip, $page_size)->values()->map(function (array $shopifyProduct) {
                return $this->mapShopifyProductForAppList($shopifyProduct);
            })->values();

            $data = [
                'products' => $products,
                'pagination' => [
                    'current_page' => intval($current_page),
                    'total_pages' => $page_count,
                    'total_items' => $count,
                    'page_size' => intval($page_size),
                ]
            ];
            return response_api(true, 200, null, $data);
        } catch (\Exception $e) {
            return response_api(false, 500, $e->getMessage(), []);
        }
    }

    /**
     * Word-aware filter: every token must match somewhere (name, description, sku, brand or category name).
     */
    private function applyProductSmartKeywordFilter($query, string $keyword): void
    {
        $tokens = $this->parseProductKeywordTokens($keyword);
        foreach ($tokens as $token) {
            $query->where(function ($q) use ($token) {
                $this->applySingleKeywordTokenFilter($q, $token);
            });
        }
    }

    private function applySingleKeywordTokenFilter($query, string $token): void
    {
        $like = '%' . $this->escapeLikeString($token) . '%';
        $query->where(function ($q) use ($like) {
            $q->where('sku', 'like', $like)
                ->orWhereHas('translations', function ($tr) use ($like) {
                    $tr->where(function ($t) use ($like) {
                        $t->where('name', 'like', $like)
                            ->orWhere('description', 'like', $like);
                    });
                })
                ->orWhereHas('brand', function ($br) use ($like) {
                    $br->whereHas('translations', function ($bt) use ($like) {
                        $bt->where('name', 'like', $like);
                    });
                })
                ->orWhereHas('category', function ($cat) use ($like) {
                    $cat->whereHas('translations', function ($ct) use ($like) {
                        $ct->where('name', 'like', $like);
                    });
                });
        });
    }

    /**
     * Splits on whitespace (Unicode-aware). Multiple words are AND’ed: each must match somewhere.
     *
     * @return list<string>
     */
    private function parseProductKeywordTokens(string $keyword): array
    {
        $split = preg_split('/\s+/u', $keyword, -1, PREG_SPLIT_NO_EMPTY);
        if (!is_array($split) || $split === []) {
            return [$keyword];
        }
        $tokens = array_values(array_filter(array_map('trim', $split), function ($t) {
            return $t !== '';
        }));

        if ($tokens === []) {
            return [$keyword];
        }

        if (count($tokens) === 1) {
            return [$keyword];
        }

        return $tokens;
    }

    private function escapeLikeString(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $value);
    }

    private function applyProductKeywordRelevanceOrder($query, string $keyword): void
    {
        $likeContains = '%' . $this->escapeLikeString($keyword) . '%';
        $likeStart = $this->escapeLikeString($keyword) . '%';

        $relevance = 'GREATEST(
            IFNULL((
                SELECT MAX(
                    CASE
                        WHEN LOWER(pt.name) = LOWER(?) THEN 100
                        WHEN LOWER(pt.name) LIKE LOWER(?) THEN 85
                        WHEN LOWER(pt.name) LIKE LOWER(?) THEN 70
                        WHEN LOWER(COALESCE(pt.description, \'\')) LIKE LOWER(?) THEN 35
                        ELSE 0
                    END
                )
                FROM product_translations AS pt
                WHERE pt.product_id = products.id AND pt.deleted_at IS NULL
            ), 0),
            CASE
                WHEN products.sku IS NOT NULL AND LOWER(products.sku) = LOWER(?) THEN 50
                WHEN products.sku IS NOT NULL AND LOWER(products.sku) LIKE LOWER(?) THEN 25
                ELSE 0
            END,
            IFNULL((
                SELECT MAX(CASE WHEN LOWER(bt.name) LIKE LOWER(?) THEN 20 ELSE 0 END)
                FROM brand_translations AS bt
                WHERE bt.brand_id = products.brand_id AND bt.deleted_at IS NULL
            ), 0),
            IFNULL((
                SELECT MAX(CASE WHEN LOWER(ct.name) LIKE LOWER(?) THEN 20 ELSE 0 END)
                FROM category_translations AS ct
                WHERE ct.category_id = products.category_id AND ct.deleted_at IS NULL
            ), 0)
        )';

        $query->orderByRaw('(' . $relevance . ') DESC', [
            $keyword,
            $likeStart,
            $likeContains,
            $likeContains,
            $keyword,
            $likeContains,
            $likeContains,
            $likeContains,
        ])->orderBy('products.created_at', 'desc');
    }


    public function show($id)
    {
        try {
            $product = $this->fetchShopifyProductById((int) $id);
            if (!$product) {
                return response_api(false, 404, null, empObj());
            }

            return response_api(true, 200, null, $this->mapShopifyProductForAppShow($product));
        } catch (\Exception $e) {
            return response_api(false, 500, $e->getMessage(), []);
        }
    }


    public function byCategory($request, $categoryId)
    {
        try {
            $page_size = isset($request['page_size']) ? (int) $request['page_size'] : max_pagination();
            $page_size = $page_size > 0 ? $page_size : max_pagination();
            $current_page = isset($request['page_number']) ? (int) $request['page_number'] : 1;
            $current_page = $current_page > 0 ? $current_page : 1;

            $collectionProductIds = $this->fetchShopifyProductIdsForCollection((int) $categoryId);
            $shopifyProducts = $this->fetchAllShopifyProductsFromApi(250);
            $filtered = $this->filterShopifyProducts($shopifyProducts, '', null, null, null, $collectionProductIds);

            $count = $filtered->count();
            $page_count = max((int) ceil($count / $page_size), 1);
            $current_page = min($current_page, $page_count);
            $skip = ($current_page - 1) * $page_size;
            $products = $filtered->slice($skip, $page_size)->values()->map(function (array $shopifyProduct) {
                return $this->mapShopifyProductForAppList($shopifyProduct);
            })->values();

            $data = [
                'products' => $products,
                'pagination' => [
                    'current_page' => intval($current_page),
                    'total_pages' => $page_count,
                    'total_items' => $count,
                    'page_size' => intval($page_size),
                ]
            ];

            return response_api(true, 200, null, $data);
        } catch (\Exception $e) {
            return response_api(false, 500, $e->getMessage(), []);
        }
    }

    public function byBrand($request, $brandId)
    {
        try {
            $page_size = isset($request['page_size']) ? (int) $request['page_size'] : max_pagination();
            $page_size = $page_size > 0 ? $page_size : max_pagination();
            $current_page = isset($request['page_number']) ? (int) $request['page_number'] : 1;
            $current_page = $current_page > 0 ? $current_page : 1;

            $shopifyProducts = $this->fetchAllShopifyProductsFromApi(250);
            $filtered = $this->filterShopifyProducts($shopifyProducts, '', null, (int) $brandId, null);

            $count = $filtered->count();
            $page_count = max((int) ceil($count / $page_size), 1);
            $current_page = min($current_page, $page_count);
            $skip = ($current_page - 1) * $page_size;
            $products = $filtered->slice($skip, $page_size)->values()->map(function (array $shopifyProduct) {
                return $this->mapShopifyProductForAppList($shopifyProduct);
            })->values();

            $data = [
                'products' => $products,
                'pagination' => [
                    'current_page' => intval($current_page),
                    'total_pages' => $page_count,
                    'total_items' => $count,
                    'page_size' => intval($page_size),
                ]
            ];

            return response_api(true, 200, null, $data);
        } catch (\Exception $e) {
            return response_api(false, 500, $e->getMessage(), []);
        }
    }

    private function fetchAllShopifyProductsFromApi(int $perPage): Collection
    {
        $storeDomain = (string) config('services.shopify.store_domain');
        $adminToken = (string) config('services.shopify.admin_access_token');
        $apiVersion = (string) config('services.shopify.api_version', '2024-10');

        if ($storeDomain === '' || $adminToken === '') {
            Log::warning('Shopify products live fetch skipped: missing configuration.');
            return collect();
        }

        $perPage = min(max($perPage, 1), 250);
        $headers = ['X-Shopify-Access-Token' => $adminToken];
        $fields = 'id,title,body_html,vendor,product_type,status,created_at,tags,variants,image,images';
        $url = "https://{$storeDomain}/admin/api/{$apiVersion}/products.json";
        $query = ['limit' => $perPage, 'fields' => $fields];
        $all = collect();
        $nextUrl = $url;
        $useQuery = true;

        while (true) {
            $response = $useQuery
                ? Http::withHeaders($headers)->get($nextUrl, $query)
                : Http::withHeaders($headers)->get($nextUrl);

            if (!$response->successful()) {
                Log::error('Shopify products live fetch failed.', ['status' => $response->status()]);
                break;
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

        return $all->values();
    }

    private function fetchShopifyProductById(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $storeDomain = (string) config('services.shopify.store_domain');
        $adminToken = (string) config('services.shopify.admin_access_token');
        $apiVersion = (string) config('services.shopify.api_version', '2024-10');
        if ($storeDomain === '' || $adminToken === '') {
            return null;
        }

        $response = Http::withHeaders(['X-Shopify-Access-Token' => $adminToken])->get(
            "https://{$storeDomain}/admin/api/{$apiVersion}/products/{$id}.json",
            ['fields' => 'id,title,body_html,vendor,product_type,status,created_at,tags,variants,image,images']
        );

        if (!$response->successful()) {
            return null;
        }

        $product = $response->json('product');
        return is_array($product) ? $product : null;
    }

    private function parseShopifyLinkHeaderRel(?string $linkHeader, string $relName): ?string
    {
        if ($linkHeader === null || $linkHeader === '') {
            return null;
        }

        foreach (explode(',', $linkHeader) as $part) {
            $relPattern = preg_quote($relName, '/');
            if (preg_match('/<([^>]+)>\s*;\s*rel="?'.$relPattern.'"?/i', trim($part), $m)) {
                return $m[1];
            }
        }

        return null;
    }

    private function filterShopifyProducts(
        Collection $products,
        string $keyword = '',
        ?int $categoryId = null,
        ?int $brandId = null,
        ?bool $recentOnly = null,
        ?array $collectionProductIds = null
    ): Collection
    {
        $keyword = mb_strtolower(trim($keyword));
        $categoryNames = $this->resolveCategoryNames($categoryId);
        $brandNames = $this->resolveBrandNames($brandId);
        $collectionIdsMap = is_array($collectionProductIds) ? array_fill_keys($collectionProductIds, true) : null;

        return $products->filter(function ($product) use ($keyword, $categoryNames, $brandNames, $recentOnly, $collectionIdsMap) {
            $status = mb_strtolower((string) data_get($product, 'status', 'active'));
            if ($status !== 'active') {
                return false;
            }

            if (is_array($collectionIdsMap)) {
                $productId = (int) data_get($product, 'id', 0);
                if ($productId <= 0 || !isset($collectionIdsMap[$productId])) {
                    return false;
                }
            }

            if (!empty($categoryNames)) {
                $productType = mb_strtolower((string) data_get($product, 'product_type', ''));
                $hasCategory = collect($categoryNames)->contains(fn($name) => $name !== '' && str_contains($productType, $name));
                if (!$hasCategory) {
                    return false;
                }
            }

            if (!empty($brandNames)) {
                $vendor = mb_strtolower((string) data_get($product, 'vendor', ''));
                $hasBrand = collect($brandNames)->contains(fn($name) => $name !== '' && str_contains($vendor, $name));
                if (!$hasBrand) {
                    return false;
                }
            }

            if ($keyword !== '') {
                $text = mb_strtolower(
                    trim((string) data_get($product, 'title', '') . ' ' .
                        (string) data_get($product, 'body_html', '') . ' ' .
                        (string) data_get($product, 'vendor', '') . ' ' .
                        (string) data_get($product, 'product_type', ''))
                );
                $sku = mb_strtolower((string) data_get($product, 'variants.0.sku', ''));
                if (!str_contains($text, $keyword) && !str_contains($sku, $keyword)) {
                    return false;
                }
            }

            if ($recentOnly === true) {
                $createdAt = (string) data_get($product, 'created_at', '');
                if ($createdAt === '') {
                    return false;
                }
            }

            return true;
        })->values();
    }

    /**
     * Admin list: category_id may be a local Category PK (product_type hints) or a Shopify collection ID.
     */
    private function resolveDashboardCategoryFilters(?int $categoryId): array
    {
        if ($categoryId === null || $categoryId <= 0) {
            return [null, null];
        }

        if ($this->resolveCategoryNames($categoryId) !== []) {
            return [$categoryId, null];
        }

        $collectionIds = $this->fetchShopifyProductIdsForCollection($categoryId);
        if ($collectionIds !== []) {
            return [null, $collectionIds];
        }

        return [null, []];
    }

    private function fetchShopifyProductIdsForCollection(int $collectionId): array
    {
        if ($collectionId <= 0) {
            return [];
        }

        $storeDomain = (string) config('services.shopify.store_domain');
        $adminToken = (string) config('services.shopify.admin_access_token');
        $apiVersion = (string) config('services.shopify.api_version', '2024-10');

        if ($storeDomain === '' || $adminToken === '') {
            return [];
        }

        $headers = ['X-Shopify-Access-Token' => $adminToken];
        $url = "https://{$storeDomain}/admin/api/{$apiVersion}/collects.json";
        $query = [
            'collection_id' => $collectionId,
            'limit' => 250,
            'fields' => 'product_id',
        ];

        $allIds = collect();
        $nextUrl = $url;
        $useQuery = true;

        while (true) {
            $response = $useQuery
                ? Http::withHeaders($headers)->get($nextUrl, $query)
                : Http::withHeaders($headers)->get($nextUrl);

            if (!$response->successful()) {
                Log::error('Shopify collection products fetch failed.', [
                    'collection_id' => $collectionId,
                    'status' => $response->status(),
                ]);
                break;
            }

            $ids = collect($response->json('collects') ?? [])
                ->pluck('product_id')
                ->filter()
                ->map(fn($id) => (int) $id)
                ->values();

            if ($ids->isNotEmpty()) {
                $allIds = $allIds->merge($ids);
            }

            $next = $this->parseShopifyLinkHeaderRel($response->header('Link'), 'next');
            if ($next === null) {
                break;
            }

            $nextUrl = $next;
            $useQuery = false;
        }

        // Some collections (especially smart collections) may not return full membership from REST collects.
        // Merge with GraphQL collection.products to ensure products appear in every collection they belong to.
        $graphQlIds = $this->fetchShopifyProductIdsForCollectionViaGraphQl($storeDomain, $apiVersion, $adminToken, $collectionId);

        return $allIds
            ->merge($graphQlIds)
            ->map(fn($id) => (int) $id)
            ->filter(fn($id) => $id > 0)
            ->unique()
            ->values()
            ->all();
    }

    private function fetchShopifyProductIdsForCollectionViaGraphQl(
        string $storeDomain,
        string $apiVersion,
        string $adminToken,
        int $collectionId
    ): Collection {
        if ($collectionId <= 0) {
            return collect();
        }

        $url = "https://{$storeDomain}/admin/api/{$apiVersion}/graphql.json";
        $query = <<<'GQL'
query CollectionProducts($id: ID!, $after: String) {
  node(id: $id) {
    ... on Collection {
      products(first: 250, after: $after) {
        nodes {
          id
        }
        pageInfo {
          hasNextPage
          endCursor
        }
      }
    }
  }
}
GQL;

        $allIds = collect();
        $after = null;

        while (true) {
            $response = Http::withHeaders([
                'X-Shopify-Access-Token' => $adminToken,
                'Content-Type' => 'application/json',
            ])->post($url, [
                'query' => $query,
                'variables' => [
                    'id' => "gid://shopify/Collection/{$collectionId}",
                    'after' => $after,
                ],
            ]);

            if (!$response->successful()) {
                Log::error('Shopify GraphQL collection products fetch failed.', [
                    'collection_id' => $collectionId,
                    'status' => $response->status(),
                ]);
                break;
            }

            $nodes = collect(data_get($response->json(), 'data.node.products.nodes', []));
            $pageInfo = data_get($response->json(), 'data.node.products.pageInfo', []);

            $ids = $nodes
                ->pluck('id')
                ->map(function ($gid) {
                    if (!is_string($gid) || $gid === '') {
                        return 0;
                    }
                    $parts = explode('/', $gid);
                    return (int) end($parts);
                })
                ->filter(fn($id) => $id > 0)
                ->values();

            if ($ids->isNotEmpty()) {
                $allIds = $allIds->merge($ids);
            }

            $hasNextPage = (bool) data_get($pageInfo, 'hasNextPage', false);
            if (!$hasNextPage) {
                break;
            }

            $after = data_get($pageInfo, 'endCursor');
            if (!is_string($after) || $after === '') {
                break;
            }
        }

        return $allIds->unique()->values();
    }

    private function resolveCategoryNames(?int $categoryId): array
    {
        if (!$categoryId) {
            return [];
        }

        $category = Category::query()->find($categoryId);
        if (!$category) {
            return [];
        }

        return collect(['ar', 'en'])
            ->map(fn($lang) => mb_strtolower(trim((string) optional($category->translation($lang))->name)))
            ->filter(fn($name) => $name !== '')
            ->values()
            ->all();
    }

    private function resolveBrandNames(?int $brandId): array
    {
        if (!$brandId) {
            return [];
        }

        $brand = Brand::query()->find($brandId);
        if (!$brand) {
            return [];
        }

        return collect(['ar', 'en'])
            ->map(fn($lang) => mb_strtolower(trim((string) optional($brand->translation($lang))->name)))
            ->filter(fn($name) => $name !== '')
            ->values()
            ->all();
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

    private function mapShopifyProductForAppList(array $product): array
    {
        $variant = (array) data_get($product, 'variants.0', []);
        $prices = $this->mapShopifyVariantToLocalPrices((float) ($variant['price'] ?? 0), (float) ($variant['compare_at_price'] ?? 0));
        $quantity = (int) ($variant['inventory_quantity'] ?? 0);

        return [
            'id' => (int) ($product['id'] ?? 0),
            'name' => (string) ($product['title'] ?? ''),
            'sku' => (string) ($variant['sku'] ?? ''),
            'main_image' => (string) data_get($product, 'image.src', ''),
            'price' => (float) $prices['price'],
            'discounted_price' => $prices['discounted_price'] !== null ? (float) $prices['discounted_price'] : null,
            'current_price' => $prices['discounted_price'] !== null ? (float) $prices['discounted_price'] : (float) $prices['price'],
            'has_discount' => $prices['discounted_price'] !== null && $prices['discounted_price'] < $prices['price'],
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
            'is_active' => mb_strtolower((string) ($product['status'] ?? 'active')) === 'active',
            'is_recently' => false,
        ];
    }

    private function mapShopifyProductForAppShow(array $product): array
    {
        $base = $this->mapShopifyProductForAppList($product);
        $base['description'] = trim(strip_tags((string) ($product['body_html'] ?? '')));
        $base['images'] = collect($product['images'] ?? [])->map(function ($img) {
            return [
                'id' => (int) ($img['id'] ?? 0),
                'image' => (string) ($img['src'] ?? ''),
            ];
        })->values()->all();

        return $base;
    }

    private function mapShopifyProductForDashboardList(array $product): array
    {
        $variant = (array) data_get($product, 'variants.0', []);
        $prices = $this->mapShopifyVariantToLocalPrices((float) ($variant['price'] ?? 0), (float) ($variant['compare_at_price'] ?? 0));
        $quantity = (int) ($variant['inventory_quantity'] ?? 0);
        $name = (string) ($product['title'] ?? '');
        $description = trim(strip_tags((string) ($product['body_html'] ?? '')));

        return [
            'id' => (int) ($product['id'] ?? 0),
            'name_en' => $name,
            'name_ar' => $name,
            'sku' => (string) ($variant['sku'] ?? ''),
            'description_en' => $description,
            'description_ar' => $description,
            'main_image' => (string) data_get($product, 'image.src', ''),
            'price' => (float) $prices['price'],
            'discounted_price' => $prices['discounted_price'] !== null ? (float) $prices['discounted_price'] : null,
            'has_discount' => $prices['discounted_price'] !== null && $prices['discounted_price'] < $prices['price'],
            'quantity' => $quantity,
            'in_stock' => $quantity > 0,
            'stock_status' => $quantity > 0 ? 'In Stock' : 'Out of Stock',
            'images' => collect($product['images'] ?? [])->map(function ($img) {
                return [
                    'id' => (int) ($img['id'] ?? 0),
                    'image' => (string) ($img['src'] ?? ''),
                ];
            })->values()->all(),
            'brand' => [
                'id' => null,
                'name_en' => (string) ($product['vendor'] ?? ''),
                'name_ar' => (string) ($product['vendor'] ?? ''),
            ],
            'category' => [
                'id' => null,
                'name_en' => (string) ($product['product_type'] ?? ''),
                'name_ar' => (string) ($product['product_type'] ?? ''),
            ],
            'is_active' => mb_strtolower((string) ($product['status'] ?? 'active')) === 'active',
            'is_recently' => true,
        ];
    }

    private function mapShopifyProductForDashboardShow(array $product): array
    {
        return $this->mapShopifyProductForDashboardList($product);
    }

    /**
     * Add/Remove product from favorites
     */
    public function toggleFavorite($productId)
    {
        try {
            $userId = authApiId();
            $product = $this->resolveOrSyncFavoriteProduct((int) $productId);
            if (!$product || !$product->is_active) {
                return response_api(false, 404, 'Product not found', empObj());
            }

            // Check if product is already favorited
            $isFavorited = Favorite::where('user_id', $userId)->where('product_id', $product->id)->first();

            if ($isFavorited) {
                // Remove from favorites
                $isFavorited->delete();
            } else {
                // Add to favorites
                Favorite::create([
                    'user_id' => $userId,
                    'product_id' => $product->id,
                ]);
            }

            return response_api(true, 200, null, empObj());
        } catch (\Exception $e) {
            return response_api(false, 500, $e->getMessage(), []);
        }
    }

    public function favorites($request)
    {
        try {
            $userId = authApiId();

            $page_size = isset($request['page_size']) ? (int) $request['page_size'] : max_pagination();
            $page_size = $page_size > 0 ? $page_size : max_pagination();
            $page_number = isset($request['page_number']) ? (int) $request['page_number'] : 1;
            $page_number = $page_number > 0 ? $page_number : 1;
            $current_page = $page_number;

            $favorites = Favorite::where('user_id', $userId)
                ->with('product')
                ->orderBy('created_at', 'desc')
                ->get();

            $products = $favorites->map(function ($favorite) {
                $product = $favorite->product;
                if (!$product || !$product->is_active) {
                    return null;
                }

                if (!empty($product->shopify_product_id)) {
                    $live = $this->fetchShopifyProductById((int) $product->shopify_product_id);
                    if (is_array($live)) {
                        $mapped = $this->mapShopifyProductForAppList($live);
                        $mapped['is_favorite'] = true;
                        return $mapped;
                    }
                }

                $mappedLocal = ProductListResource::make($product->loadMissing(Product::withForApiListResource()))->resolve();
                $mappedLocal['is_favorite'] = true;
                return $mappedLocal;
                });

            $products = $products->filter()->values();
            $count = $products->count();
            $page_count = page_count($count, $page_size);

            $page_number = $page_number - 1;
            $page_number = $page_number > $page_count ? $page_count - 1 : $page_number;

            $page_number = max(0, $page_number);

            $paginatedProducts = $products->slice($page_number * $page_size, $page_size)->values();

            if ($count === 0) {
                $data = [
                    'products' => [],
                    'pagination' => [
                        'current_page' => intval($current_page),
                        'total_pages' => $page_count,
                        'total_items' => $count,
                        'page_size' => intval($page_size),
                    ]
                ];
                return response_api(true, 200, null, $data);
            }

            $data = [
                'products' => $paginatedProducts,
                'pagination' => [
                    'current_page' => intval($current_page),
                    'total_pages' => $page_count,
                    'total_items' => $count,
                    'page_size' => intval($page_size),
                ]
            ];

            return response_api(true, 200, null, $data);
        } catch (\Exception $e) {
            return response_api(false, 500, $e->getMessage(), []);
        }
    }

    private function resolveOrSyncFavoriteProduct(int $incomingProductId): ?Product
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
        $prices = $this->mapShopifyVariantToLocalPrices(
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
            'sku' => $this->buildUniqueShopifySku((string) ($variant['sku'] ?? ''), $shopifyId),
            'main_image' => data_get($shopifyProduct, 'image.src'),
            'price' => $prices['price'],
            'discounted_price' => $prices['discounted_price'],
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

    private function buildUniqueShopifySku(string $sku, int $shopifyId): ?string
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
}
