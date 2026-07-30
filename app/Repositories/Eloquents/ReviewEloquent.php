<?php

namespace App\Repositories\Eloquents;

use App\Http\Resources\ReviewDashResource;
use App\Http\Resources\ReviewResource;
use App\Models\Review;
use App\Repositories\Uploader;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class ReviewEloquent extends Uploader
{

    protected $review;

    public function __construct(Review $review)
    {
        $this->review = $review;
    }

    public function index($request)
    {
        try {
            $page_size = isset($request['page_size']) ? $request['page_size'] : max_pagination();
            $page_number = isset($request['page_number']) ? $request['page_number'] : 1;
            $current_page = isset($request['page_number']) ? $request['page_number'] : 1;

            $query = $this->review->orderBy('created_at', 'desc');

            $count = $query->count();
            $page_count = page_count($count, $page_size);
            $page_number = $page_number - 1;
            $page_number = $page_number > $page_count ? $page_count - 1 : $page_number;

            $reviews = $query->take($page_size)->skip((int)$page_number * $page_size)->latest()->get();

            $data = [
                'products' => ReviewResource::collection($reviews),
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

    public function indexDash($request)
    {
        try {
            $page_size = isset($request['page_size']) ? $request['page_size'] : max_pagination();
            $page_number = isset($request['page_number']) ? $request['page_number'] : 1;
            $current_page = isset($request['page_number']) ? $request['page_number'] : 1;

            $query = $this->review->orderBy('created_at', 'desc');

            $count = $query->count();
            $page_count = page_count($count, $page_size);
            $page_number = $page_number - 1;
            $page_number = $page_number > $page_count ? $page_count - 1 : $page_number;

            $reviews = $query->take($page_size)->skip((int)$page_number * $page_size)->latest()->get();

            $data = [
                'products' => ReviewDashResource::collection($reviews),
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
            $review = $this->review->find($id);

            if (!$review) {
                return response_api(false, 404, null, empObj());
            }

            return response_api(true, 200, null, new ReviewDashResource($review));
        } catch (\Exception $e) {
            return response_api(false, 500, $e->getMessage(), []);
        }
    }

    public function create($request)
    {
        DB::beginTransaction();
        try {
            $review = $this->review->create([]);

            if (isset($request->video)) {
                $review->update([
                    'video' => $this->storeImage('reviews', 'video'),
                ]);
            }

            if (isset($request->image)) {
                $review->update([
                    'image' => $this->storeImage('reviews', 'image'),
                ]);
            }

            foreach (($request->translations ?? []) as $translation) {
                $review->translations()->create([
                    'language' => $translation['language'],
                    'title' => $translation['title'],
                ]);
            }

            DB::commit();

            return response_api(true, 200, __('app.success'),  new ReviewDashResource($review));
        } catch (Exception $ex) {
            DB::rollBack();
            return response_api(false, 422, null, $ex);
        }
    }

    public function update($request, $id)
    {
        DB::beginTransaction();
        try {

            $review = $this->review->find($id);

            if (!$review) {
                return response_api(false, 404, null, empObj());
            }

            if (isset($request->video)) {
                $review->update([
                    'video' => $this->storeImage('reviews', 'video'),
                ]);
            }

            if (isset($request->image)) {
                $review->update([
                    'image' => $this->storeImage('reviews', 'image'),
                ]);
            }

            foreach (($request->translations ?? []) as $translation) {
                $review->translations()->updateOrCreate(
                    ['language' => $translation['language']],
                    [
                        'title' => $translation['title'],
                    ]
                );
            }

            DB::commit();

            return response_api(true, 200, __('app.success'),  new ReviewDashResource($review));
        } catch (Exception $ex) {
            DB::rollBack();
            return response_api(false, 422, null, $ex);
        }
    }

    function delete($id)
    {
        $review = $this->review->find($id);

        if (!$review) {
            return response_api(false, 404, null, empObj());
        }
        try {
            $review->delete();
            return response_api(true, 200, null, empObj());
        } catch (QueryException $e) {
            return response_api(false, 500, "Error deleting review", "Error deleting review");
        }
    }
}
