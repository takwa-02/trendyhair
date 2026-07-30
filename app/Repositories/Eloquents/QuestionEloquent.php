<?php

namespace App\Repositories\Eloquents;

use App\Http\Resources\QuestionDashResource;
use App\Models\Answer;
use App\Models\Question;
use App\Repositories\Uploader;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class QuestionEloquent extends Uploader
{

    protected $question;

    public function __construct(Question $question)
    {
        $this->question = $question;
    }

    public function anyData($request)
    {
        try {
            $page_size = isset($request['page_size']) ? $request['page_size'] : max_pagination();
            $page_number = isset($request['page_number']) ? $request['page_number'] : 1;
            $current_page = isset($request['page_number']) ? $request['page_number'] : 1;

            $query = $this->question->orderBy('created_at', 'desc');

            $count = $query->count();
            $page_count = page_count($count, $page_size);
            $page_number = $page_number - 1;
            $page_number = $page_number > $page_count ? $page_count - 1 : $page_number;

            $questions = $query->take($page_size)->skip((int)$page_number * $page_size)->latest()->get();

            $data = [
                'data' => QuestionDashResource::collection($questions),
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
            $question = $this->question->find($id);

            if (!$question) {
                return response_api(false, 404, null, empObj());
            }

            return response_api(true, 200, null, new QuestionDashResource($question));
        } catch (\Exception $e) {
            return response_api(false, 500, $e->getMessage(), []);
        }
    }

    public function create($request)
    {
        DB::beginTransaction();
        try {
            $question = $this->question->create([
                'is_active' => $request->is_active ?? 1,
            ]);

            foreach (($request->translations ?? []) as $translation) {
                $question->translations()->create([
                    'language' => $translation['language'],
                    'question' => $translation['question'],
                ]);
            }

            foreach ($request->answers as $answer) {
                $createAnswer = Answer::create([
                    'question_id' => $question->id,
                    'is_correct' => (bool)$answer['is_correct'],
                    'order' => $answer['order'],
                ]);
                foreach (($answer['translations'] ?? []) as $translation) {
                    $createAnswer->translations()->create([
                        'language' => $translation['language'],
                        'answer' => $translation['answer'],
                    ]);
                }
            }

            DB::commit();

            return response_api(true, 200, __('app.success'),  new QuestionDashResource($question));
        } catch (Exception $ex) {
            DB::rollBack();
            return response_api(false, 422, null, $ex);
        }
    }

    public function update($request, $id)
    {
        DB::beginTransaction();
        try {

            $question = $this->question->find($id);

            if (!$question) {
                return response_api(false, 404, null, empObj());
            }

            $question->update([
                'is_active' => $request->is_active ?? 1,
            ]);

            foreach (($request->translations ?? []) as $translation) {
                $question->translations()->updateOrCreate(
                    ['language' => $translation['language']],
                    [
                    'language' => $translation['language'],
                    'question' => $translation['question'],
                ]);
            }

            foreach ($request->answers as $answer) {
                $findAnswer = Answer::find($answer['id']);
                if (!$findAnswer) {
                    return response_api(false, 404, null, empObj());
                }

                $findAnswer->update([
                    'question_id' => $question->id,
                    'is_correct' => (bool)$answer['is_correct'],
                    'order' => $answer['order'],
                ]);

                foreach (($answer['translations'] ?? []) as $translation) {
                    $findAnswer->translations()->updateOrCreate(
                    ['language' => $translation['language']],
                    [
                        'language' => $translation['language'],
                        'answer' => $translation['answer'],
                    ]);
                }
            }

            DB::commit();

            return response_api(true, 200, __('app.success'),  new QuestionDashResource($question));
        } catch (Exception $ex) {
            DB::rollBack();
            return response_api(false, 422, null, $ex);
        }
    }

    function delete($id)
    {
        $question = $this->question->find($id);

        if (!$question) {
            return response_api(false, 404, null, empObj());
        }
        try {
            $question->delete();
            return response_api(true, 200, null, empObj());
        } catch (QueryException $e) {
            return response_api(false, 500, "Error deleting question", "Error deleting question");
        }
    }
}
