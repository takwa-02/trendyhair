<?php

namespace App\Repositories\Eloquents;

use App\Http\Resources\CompetitionAnswerDashResource;
use App\Models\CompetitionAnswer;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class CompetitionAnswerEloquent
{
    protected CompetitionAnswer $model;

    public function __construct(CompetitionAnswer $model)
    {
        $this->model = $model;
    }

    public function anyData(array $request)
    {
        try {
            $page_size = $request['page_size'] ?? max_pagination();
            $page_number = $request['page_number'] ?? 1;
            $current_page = $page_number;

            $query = $this->model->newQuery()->with('question');

            if (! empty($request['competition_question_id'])) {
                $query->where('competition_question_id', $request['competition_question_id']);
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
                'data' => CompetitionAnswerDashResource::collection($items),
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
            $answer = $this->model->with('question')->find($id);

            if (! $answer) {
                return response_api(false, 404, null, empObj());
            }

            return response_api(true, 200, null, new CompetitionAnswerDashResource($answer));
        } catch (\Exception $e) {
            return response_api(false, 500, $e->getMessage(), []);
        }
    }

    public function create($request)
    {
        DB::beginTransaction();
        try {
            $answer = $this->model->create([
                'competition_question_id' => $request->competition_question_id,
                'name' => $request->name,
                'status' => $request->status ?? CompetitionAnswer::STATUS_ACTIVE,
                'sort_by' => $request->sort_by ?? 0,
                'is_correct' => $request->is_correct ?? false,
            ]);

            DB::commit();

            $answer->load('question');

            return response_api(true, 200, __('app.success'), new CompetitionAnswerDashResource($answer));
        } catch (Exception $ex) {
            DB::rollBack();

            return response_api(false, 422, null, $ex);
        }
    }

    public function update($request, $id)
    {
        DB::beginTransaction();
        try {
            $answer = $this->model->find($id);

            if (! $answer) {
                return response_api(false, 404, null, empObj());
            }

            $answer->update([
                'competition_question_id' => $request->competition_question_id ?? $answer->competition_question_id,
                'name' => $request->name ?? $answer->name,
                'status' => $request->status ?? $answer->status,
                'sort_by' => $request->sort_by ?? $answer->sort_by,
                'is_correct' => $request->has('is_correct') ? $request->is_correct : $answer->is_correct,
            ]);

            DB::commit();

            $answer->load('question');

            return response_api(true, 200, __('app.success'), new CompetitionAnswerDashResource($answer->fresh()));
        } catch (Exception $ex) {
            DB::rollBack();

            return response_api(false, 422, null, $ex);
        }
    }

    public function delete($id)
    {
        $answer = $this->model->find($id);

        if (! $answer) {
            return response_api(false, 404, null, empObj());
        }

        try {
            $answer->delete();

            return response_api(true, 200, null, empObj());
        } catch (QueryException $e) {
            return response_api(false, 500, 'Error deleting competition answer', 'Error deleting competition answer');
        }
    }
}
