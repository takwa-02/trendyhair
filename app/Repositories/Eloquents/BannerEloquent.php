<?php

namespace App\Repositories\Eloquents;

use App\Http\Resources\BannerDashResource;
use App\Models\Banner;
use App\Repositories\Uploader;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class BannerEloquent extends Uploader
{

    protected $banner;

    public function __construct(Banner $banner)
    {
        $this->banner = $banner;
    }

    public function anyData($request)
    {
        try {
            $page_size = isset($request['page_size']) ? $request['page_size'] : max_pagination();
            $page_number = isset($request['page_number']) ? $request['page_number'] : 1;
            $current_page = isset($request['page_number']) ? $request['page_number'] : 1;

            $query = $this->banner->orderBy('created_at', 'desc');

            $count = $query->count();
            $page_count = page_count($count, $page_size);
            $page_number = $page_number - 1;
            $page_number = $page_number > $page_count ? $page_count - 1 : $page_number;

            $banners = $query->take($page_size)->skip((int)$page_number * $page_size)->latest()->get();

            $data = [
                'data' => BannerDashResource::collection($banners),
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
            $banner = $this->banner->find($id);

            if (!$banner) {
                return response_api(false, 404, null, empObj());
            }

            return response_api(true, 200, null, new BannerDashResource($banner));
        } catch (\Exception $e) {
            return response_api(false, 500, $e->getMessage(), []);
        }
    }

    public function create($request)
    {
        DB::beginTransaction();
        try {
            $banner = $this->banner->create([
                'url' => $request->url,
                'position' => $request->position,
                'is_active' => $request->is_active ?? 1,
            ]);

            if (isset($request->image)) {
                $banner->update([
                    'image' => $this->storeImage('banners', 'image'),
                ]);
            }

            foreach (($request->translations ?? []) as $translation) {
                $banner->translations()->create([
                    'language' => $translation['language'],
                    'title' => $translation['title'],
                ]);
            }

            DB::commit();

            return response_api(true, 200, __('app.success'),  new BannerDashResource($banner));
        } catch (Exception $ex) {
            DB::rollBack();
            return response_api(false, 422, null, $ex);
        }
    }

    public function update($request, $id)
    {
        DB::beginTransaction();
        try {
            $banner = $this->banner->find($id);

            if (!$banner) {
                return response_api(false, 404, null, empObj());
            }

            $banner->update([
                'url' => $request->url ?? $banner->url,
                'position' => $request->position ?? $banner->position,
                'is_active' => $request->is_active ?? $banner->is_active,
            ]);

            if (isset($request->image)) {
                $banner->update([
                    'image' => $this->storeImage('banners', 'image'),
                ]);
            }

            foreach (($request->translations ?? []) as $translation) {
                $banner->translations()->updateOrCreate(
                    ['language' => $translation['language']],
                    [
                        'title' => $translation['title'],
                    ]
                );
            }

            DB::commit();

            return response_api(true, 200, __('app.success'),  new BannerDashResource($banner));
        } catch (Exception $ex) {
            DB::rollBack();
            return response_api(false, 422, null, $ex);
        }
    }

    function delete($id)
    {
        $banner = $this->banner->find($id);

        if (!$banner) {
            return response_api(false, 404, null, empObj());
        }
        try {
            $banner->delete();
            return response_api(true, 200, null, empObj());
        } catch (QueryException $e) {
            return response_api(false, 500, "Error deleting banner", "Error deleting banner");
        }
    }
}
