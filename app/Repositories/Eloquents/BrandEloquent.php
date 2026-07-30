<?php

namespace App\Repositories\Eloquents;

use App\Http\Resources\BrandDashResource;
use App\Models\Brand;
use App\Repositories\Uploader;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class BrandEloquent extends Uploader
{

    protected $brand;

    public function __construct(Brand $brand)
    {
        $this->brand = $brand;
    }

    public function anyData($request)
    {
        try {
            $page_size = isset($request['page_size']) ? $request['page_size'] : max_pagination();
            $page_number = isset($request['page_number']) ? $request['page_number'] : 1;
            $current_page = isset($request['page_number']) ? $request['page_number'] : 1;

            $query = $this->brand->orderBy('created_at', 'desc');

            $count = $query->count();
            $page_count = page_count($count, $page_size);
            $page_number = $page_number - 1;
            $page_number = $page_number > $page_count ? $page_count - 1 : $page_number;

            $brands = $query->take($page_size)->skip((int)$page_number * $page_size)->latest()->get();

            $data = [
                'data' => BrandDashResource::collection($brands),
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

    public function show($id)
    {
        try {
            $brand = $this->brand->find($id);

            if (!$brand) {
                return response_api(false, 404, null, empObj());
            }

            return response_api(true, 200, null, new BrandDashResource($brand));
        } catch (\Exception $e) {
            return response_api(false, 500, $e->getMessage(), []);
        }
    }

    public function create($request)
    {
        DB::beginTransaction();
        try {
            $brand = $this->brand->create([
                'position' => 1,
                'is_active' => $request->is_active,
            ]);

            if (isset($request->image)) {
                $brand->update([
                    'image' => $this->storeImage('brands', 'image'),
                ]);
            }

            foreach (($request->translations ?? []) as $translation) {
                $brand->translations()->create([
                    'language' => $translation['language'],
                    'name' => $translation['name'],
                ]);
            }

            DB::commit();

            return response_api(true, 200, __('app.success'),  new BrandDashResource($brand));
        } catch (Exception $ex) {
            DB::rollBack();
            return response_api(false, 422, null, $ex);
        }
    }

    public function update($request, $id)
    {
        DB::beginTransaction();
        try {
            $brand = $this->brand->find($id);

            if (!$brand) {
                return response_api(false, 404, null, empObj());
            }

            $brand->update([
                'position' => 1,
                'is_active' => $request->is_active,
            ]);

            if (isset($request->image)) {
                $brand->update([
                    'image' => $this->storeImage('brands', 'image'),
                ]);
            }

            foreach (($request->translations ?? []) as $translation) {
                $brand->translations()->updateOrCreate(
                    ['language' => $translation['language']],
                    [
                        'name' => $translation['name'],
                    ]
                );
            }

            DB::commit();

            return response_api(true, 200, __('app.success'),  new BrandDashResource($brand));
        } catch (Exception $ex) {
            DB::rollBack();
            return response_api(false, 422, null, $ex);
        }
    }

    function delete($id)
    {
        $brand = $this->brand->find($id);

        if (!$brand) {
            return response_api(false, 404, null, empObj());
        }
        try {
            $brand->delete();
            return response_api(true, 200, null, empObj());
        } catch (QueryException $e) {
            return response_api(false, 500, "Error deleting brand", "Error deleting brand");
        }
    }
}
