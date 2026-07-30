<?php

namespace App\Repositories\Eloquents;

use App\Http\Resources\CategoryDashResource;
use App\Models\Category;
use App\Repositories\Uploader;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CategoryEloquent extends Uploader
{

    protected $category;

    public function __construct(Category $category)
    {
        $this->category = $category;
    }

    public function anyData($request)
    {
        try {
            $page_size = isset($request['page_size']) ? (int) $request['page_size'] : max_pagination();
            $page_size = $page_size > 0 ? $page_size : max_pagination();
            $current_page = isset($request['page_number']) ? (int) $request['page_number'] : 1;
            $current_page = $current_page > 0 ? $current_page : 1;

            $categories = collect($this->fetchShopifyLiveCategoriesForDashboard());
            $count = $categories->count();
            $page_count = max((int) ceil($count / $page_size), 1);
            $current_page = min($current_page, $page_count);
            $skip = ($current_page - 1) * $page_size;
            $pagedCategories = $categories->slice($skip, $page_size)->values();

            $data = [
                'data' => $pagedCategories,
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

    private function fetchShopifyLiveCategoriesForDashboard(): array
    {
        $storeDomain = (string) config('services.shopify.store_domain');
        $adminToken = (string) config('services.shopify.admin_access_token');
        $apiVersion = (string) config('services.shopify.api_version', '2024-10');

        if ($storeDomain === '' || $adminToken === '') {
            Log::warning('Shopify dashboard categories skipped: missing configuration.');
            return [];
        }

        $headers = ['X-Shopify-Access-Token' => $adminToken];
        $params = [
            'limit' => 250,
            'fields' => 'id,title,image',
        ];

        $customResponse = Http::withHeaders($headers)->get(
            "https://{$storeDomain}/admin/api/{$apiVersion}/custom_collections.json",
            $params
        );
        $smartResponse = Http::withHeaders($headers)->get(
            "https://{$storeDomain}/admin/api/{$apiVersion}/smart_collections.json",
            $params
        );

        if (!$customResponse->successful() || !$smartResponse->successful()) {
            Log::error('Failed to fetch Shopify dashboard categories.', [
                'custom_status' => $customResponse->status(),
                'smart_status' => $smartResponse->status(),
            ]);
            return [];
        }

        $mapCollection = function ($collection) {
            $title = trim((string) ($collection['title'] ?? ''));
            $id = (int) ($collection['id'] ?? 0);
            if ($id === 0 || $title === '') {
                return null;
            }

            return [
                'id' => $id,
                'name_en' => $title,
                'name_ar' => $title,
                'image' => data_get($collection, 'image.src'),
                'position' => 1,
                'is_active' => 1,
            ];
        };

        return collect($customResponse->json('custom_collections') ?? [])
            ->concat(collect($smartResponse->json('smart_collections') ?? []))
            ->map($mapCollection)
            ->filter()
            ->unique('id')
            ->values()
            ->all();
    }

    public function show($id)
    {
        try {
            $category = $this->category->find($id);

            if (!$category) {
                return response_api(false, 404, null, empObj());
            }

            return response_api(true, 200, null, new CategoryDashResource($category));
        } catch (\Exception $e) {
            return response_api(false, 500, $e->getMessage(), []);
        }
    }

    public function create($request)
    {
        DB::beginTransaction();
        try {
            $category = $this->category->create([
                'position' => 1,
                'is_active' => $request->is_active,
            ]);

            if (isset($request->image)) {
                $category->update([
                    'image' => $this->storeImage('categories', 'image'),
                ]);
            }

            foreach (($request->translations ?? []) as $translation) {
                $category->translations()->create([
                    'language' => $translation['language'],
                    'name' => $translation['name'],
                ]);
            }

            DB::commit();

            return response_api(true, 200, __('app.success'),  new CategoryDashResource($category));
        } catch (Exception $ex) {
            DB::rollBack();
            return response_api(false, 422, null, $ex);
        }
    }

    public function update($request, $id)
    {
        DB::beginTransaction();
        try {

            $category = $this->category->find($id);

            if (!$category) {
                return response_api(false, 404, null, empObj());
            }

            $category->update([
                'position' => 1,
                'is_active' => $request->is_active,
            ]);

            if (isset($request->image)) {
                $category->update([
                    'image' => $this->storeImage('categories', 'image'),
                ]);
            }

            foreach (($request->translations ?? []) as $translation) {
                $category->translations()->updateOrCreate(
                    ['language' => $translation['language']],
                    [
                        'name' => $translation['name'],
                    ]
                );
            }

            DB::commit();

            return response_api(true, 200, __('app.success'),  new CategoryDashResource($category));
        } catch (Exception $ex) {
            DB::rollBack();
            return response_api(false, 422, null, $ex);
        }
    }

    function delete($id)
    {
        $category = $this->category->find($id);

        if (!$category) {
            return response_api(false, 404, null, empObj());
        }
        try {
            $category->delete();
            return response_api(true, 200, null, empObj());
        } catch (QueryException $e) {
            return response_api(false, 500, "Error deleting category", "Error deleting category");
        }
    }
}
