<?php

namespace App\Repositories\Eloquents;

use App\Http\Resources\CompetitionQuestionDashResource;
use App\Models\CompetitionQuestion;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class CompetitionQuestionEloquent
{
    protected CompetitionQuestion $model;

    public function __construct(CompetitionQuestion $model)
    {
        $this->model = $model;
    }

    public function anyData(array $request)
    {
        try {
            $page_size = $request['page_size'] ?? max_pagination();
            $page_number = $request['page_number'] ?? 1;
            $current_page = $page_number;

            $query = $this->model->newQuery()->with('stage')->withCount('answers');

            if (! empty($request['competition_stage_id'])) {
                $query->where('competition_stage_id', $request['competition_stage_id']);
            }

            if (! empty($request['status'])) {
                $query->where('status', $request['status']);
            }

            if (! empty($request['search'])) {
                $query->where('name', 'like', '%'.$request['search'].'%');
            }

            $query->orderBy('sort_by')->orderByDesc('created_at');

            $count = $query->count();
            $page_count = page_count($count, $page_size);
            $page_number = max(0, min($page_number - 1, max(0, $page_count - 1)));

            $items = $query->take($page_size)->skip((int) $page_number * $page_size)->get();

            return response_api(true, 200, null, [
                'data' => CompetitionQuestionDashResource::collection($items),
                'pagination' => [
                    'current_page' => (int) $current_page,
                    'total_pages' => $page_count,
                    'total_items' => $count,
                    'page_size' => (int) $page_size,
                ],
            ]);
        } catch (\Exception $e) {
            return response_api(false, 500, $e->getMessage(), []);
        }
    }

    public function show($id)
    {
        try {
            $question = $this->model->with(['stage', 'answers'])->find($id);

            if (! $question) {
                return response_api(false, 404, null, empObj());
            }

            return response_api(true, 200, null, new CompetitionQuestionDashResource($question));
        } catch (\Exception $e) {
            return response_api(false, 500, $e->getMessage(), []);
        }
    }

    public function create($request)
    {
        DB::beginTransaction();
        try {
            $question = $this->model->create([
                'competition_stage_id' => $request->competition_stage_id,
                'name' => $request->name,
                'status' => $request->status ?? CompetitionQuestion::STATUS_ACTIVE,
                'sort_by' => $request->sort_by ?? 0,
            ]);

            DB::commit();

            $question->load('stage');

            return response_api(true, 200, __('app.success'), new CompetitionQuestionDashResource($question));
        } catch (Exception $ex) {
            DB::rollBack();

            return response_api(false, 422, null, $ex);
        }
    }

    public function update($request, $id)
    {
        DB::beginTransaction();
        try {
            $question = $this->model->find($id);

            if (! $question) {
                return response_api(false, 404, null, empObj());
            }

            $question->update([
                'competition_stage_id' => $request->competition_stage_id ?? $question->competition_stage_id,
                'name' => $request->name ?? $question->name,
                'status' => $request->status ?? $question->status,
                'sort_by' => $request->sort_by ?? $question->sort_by,
            ]);

            DB::commit();

            $question->load('stage');

            return response_api(true, 200, __('app.success'), new CompetitionQuestionDashResource($question->fresh()));
        } catch (Exception $ex) {
            DB::rollBack();

            return response_api(false, 422, null, $ex);
        }
    }

    public function delete($id)
    {
        $question = $this->model->find($id);

        if (! $question) {
            return response_api(false, 404, null, empObj());
        }

        try {
            $question->delete();

            return response_api(true, 200, null, empObj());
        } catch (QueryException $e) {
            return response_api(false, 500, 'Error deleting competition question', 'Error deleting competition question');
        }
    }
}
