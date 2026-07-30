<?php

namespace App\Repositories\Eloquents;

use App\Http\Resources\CityDashResource;
use App\Models\City;
use App\Repositories\Uploader;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class CityEloquent extends Uploader
{

    protected $city;

    public function __construct(City $city)
    {
        $this->city = $city;
    }

    public function anyData($request)
    {
        try {
            $page_size = isset($request['page_size']) ? $request['page_size'] : max_pagination();
            $page_number = isset($request['page_number']) ? $request['page_number'] : 1;
            $current_page = isset($request['page_number']) ? $request['page_number'] : 1;

            $query = $this->city->orderBy('created_at', 'desc');

            $count = $query->count();
            $page_count = page_count($count, $page_size);
            $page_number = $page_number - 1;
            $page_number = $page_number > $page_count ? $page_count - 1 : $page_number;

            $categories = $query->take($page_size)->skip((int)$page_number * $page_size)->latest()->get();

            $data = [
                'data' => CityDashResource::collection($categories),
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
            $city = $this->city->find($id);

            if (!$city) {
                return response_api(false, 404, null, empObj());
            }

            return response_api(true, 200, null, new CityDashResource($city));
        } catch (\Exception $e) {
            return response_api(false, 500, $e->getMessage(), []);
        }
    }

    public function create($request)
    {
        DB::beginTransaction();
        try {
            $city = $this->city->create([
                'is_active' => $request->is_active ?? 1,
                'delivery_cost' => $request->delivery_cost,
                'order_limit' => $request->order_limit,
                'governorate_id' => $request->governorate_id,
            ]);

            foreach (($request->translations ?? []) as $translation) {
                $city->translations()->create([
                    'language' => $translation['language'],
                    'name' => $translation['name'],
                ]);
            }

            DB::commit();

            return response_api(true, 200, __('app.success'),  new CityDashResource($city));
        } catch (Exception $ex) {
            DB::rollBack();
            return response_api(false, 422, null, $ex);
        }
    }

    public function update($request, $id)
    {
        DB::beginTransaction();
        try {

            $city = $this->city->find($id);

            if (!$city) {
                return response_api(false, 404, null, empObj());
            }

            $city->update([
                'is_active' => $request->is_active,
                'delivery_cost' => $request->delivery_cost,
                'order_limit' => $request->order_limit,
                'governorate_id' => $request->governorate_id,
            ]);

            foreach (($request->translations ?? []) as $translation) {
                $city->translations()->updateOrCreate(
                    ['language' => $translation['language']],
                    [
                        'name' => $translation['name'],
                    ]
                );
            }

            DB::commit();

            return response_api(true, 200, __('app.success'),  new CityDashResource($city));
        } catch (Exception $ex) {
            DB::rollBack();
            return response_api(false, 422, null, $ex);
        }
    }

    function delete($id)
    {
        $city = $this->city->find($id);

        if (!$city) {
            return response_api(false, 404, null, empObj());
        }
        try {
            $city->delete();
            return response_api(true, 200, null, empObj());
        } catch (QueryException $e) {
            return response_api(false, 500, "Error deleting city", "Error deleting city");
        }
    }
}
