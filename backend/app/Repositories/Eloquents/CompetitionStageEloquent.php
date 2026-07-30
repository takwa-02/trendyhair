<?php

namespace App\Repositories\Eloquents;

use App\Http\Resources\CompetitionStageDashResource;
use App\Models\CompetitionStage;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class CompetitionStageEloquent
{
    protected CompetitionStage $model;

    public function __construct(CompetitionStage $model)
    {
        $this->model = $model;
    }

    public function anyData(array $request)
    {
        try {
            $page_size = $request['page_size'] ?? max_pagination();
            $page_number = $request['page_number'] ?? 1;
            $current_page = $page_number;

            $query = $this->model->newQuery()->withCount('questions');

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
                'data' => CompetitionStageDashResource::collection($items),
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
            $stage = $this->model->withCount('questions')->find($id);

            if (! $stage) {
                return response_api(false, 404, null, empObj());
            }

            return response_api(true, 200, null, new CompetitionStageDashResource($stage));
        } catch (\Exception $e) {
            return response_api(false, 500, $e->getMessage(), []);
        }
    }

    public function create($request)
    {
        DB::beginTransaction();
        try {
            $stage = $this->model->create([
                'name' => $request->name,
                'status' => $request->status ?? CompetitionStage::STATUS_DRAFT,
                'question_time' => $request->question_time ?? 60,
                'prize' => $request->prize ?? 0,
                'sort_by' => $request->sort_by ?? 0,
                'stage_number_of_questions' => $request->filled('stage_number_of_questions')
                    ? $request->stage_number_of_questions
                    : null,
            ]);

            return response_api(true, 200, __('app.success'), new CompetitionStageDashResource($stage));
        } catch (Exception $ex) {
            DB::rollBack();

            return response_api(false, 422, null, $ex);
        }
    }

    public function update($request, $id)
    {
        DB::beginTransaction();
        try {
            $stage = $this->model->find($id);

            if (! $stage) {
                return response_api(false, 404, null, empObj());
            }

            $stage->update([
                'name' => $request->name ?? $stage->name,
                'status' => $request->status ?? $stage->status,
                'question_time' => $request->question_time ?? $stage->question_time,
                'prize' => $request->prize ?? $stage->prize,
                'sort_by' => $request->sort_by ?? $stage->sort_by,
                'stage_number_of_questions' => $request->exists('stage_number_of_questions')
                    ? $request->input('stage_number_of_questions')
                    : $stage->stage_number_of_questions,
            ]);

            DB::commit();

            return response_api(true, 200, __('app.success'), new CompetitionStageDashResource($stage->fresh()));
        } catch (Exception $ex) {
            DB::rollBack();

            return response_api(false, 422, null, $ex);
        }
    }

    public function delete($id)
    {
        $stage = $this->model->find($id);

        if (! $stage) {
            return response_api(false, 404, null, empObj());
        }

        try {
            $stage->delete();

            return response_api(true, 200, null, empObj());
        } catch (QueryException $e) {
            return response_api(false, 500, 'Error deleting competition stage', 'Error deleting competition stage');
        }
    }
}
