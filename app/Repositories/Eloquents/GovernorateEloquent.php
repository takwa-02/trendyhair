<?php

namespace App\Repositories\Eloquents;

use App\Http\Resources\GovernorateDashResource;
use App\Models\Governorate;
use App\Repositories\Uploader;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class GovernorateEloquent extends Uploader
{

    protected $governorate;

    public function __construct(Governorate $governorate)
    {
        $this->governorate = $governorate;
    }

    public function anyData($request)
    {
        try {
            $page_size = isset($request['page_size']) ? $request['page_size'] : max_pagination();
            $page_number = isset($request['page_number']) ? $request['page_number'] : 1;
            $current_page = isset($request['page_number']) ? $request['page_number'] : 1;

            $query = $this->governorate->orderBy('created_at', 'desc');

            $count = $query->count();
            $page_count = page_count($count, $page_size);
            $page_number = $page_number - 1;
            $page_number = $page_number > $page_count ? $page_count - 1 : $page_number;

            $categories = $query->take($page_size)->skip((int)$page_number * $page_size)->latest()->get();

            $data = [
                'data' => GovernorateDashResource::collection($categories),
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
            $governorate = $this->governorate->find($id);

            if (!$governorate) {
                return response_api(false, 404, null, empObj());
            }

            return response_api(true, 200, null, new GovernorateDashResource($governorate));
        } catch (\Exception $e) {
            return response_api(false, 500, $e->getMessage(), []);
        }
    }

    public function create($request)
    {
        DB::beginTransaction();
        try {
            $governorate = $this->governorate->create([
                'is_active' => $request->is_active,
            ]);

            foreach (($request->translations ?? []) as $translation) {
                $governorate->translations()->create([
                    'language' => $translation['language'],
                    'name' => $translation['name'],
                ]);
            }

            DB::commit();

            return response_api(true, 200, __('app.success'),  new GovernorateDashResource($governorate));
        } catch (Exception $ex) {
            DB::rollBack();
            return response_api(false, 422, null, $ex);
        }
    }

    public function update($request, $id)
    {
        DB::beginTransaction();
        try {

            $governorate = $this->governorate->find($id);

            if (!$governorate) {
                return response_api(false, 404, null, empObj());
            }

            $governorate->update([
                'is_active' => $request->is_active,
            ]);

            foreach (($request->translations ?? []) as $translation) {
                $governorate->translations()->updateOrCreate(
                    ['language' => $translation['language']],
                    [
                        'name' => $translation['name'],
                    ]
                );
            }

            DB::commit();

            return response_api(true, 200, __('app.success'),  new GovernorateDashResource($governorate));
        } catch (Exception $ex) {
            DB::rollBack();
            return response_api(false, 422, null, $ex);
        }
    }

    function delete($id)
    {
        $governorate = $this->governorate->find($id);

        if (!$governorate) {
            return response_api(false, 404, null, empObj());
        }
        try {
            $governorate->delete();
            return response_api(true, 200, null, empObj());
        } catch (QueryException $e) {
            return response_api(false, 500, "Error deleting governorate", "Error deleting governorate");
        }
    }
}
