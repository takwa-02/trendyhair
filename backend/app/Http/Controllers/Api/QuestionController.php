<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\QuestionResource;
use App\Models\Question;
use Illuminate\Http\Request;

class QuestionController extends Controller
{
    /**
     * Get random questions
     */
    public function random(Request $request)
    {
        try {
            // Get a random question ID from active questions
            $randomQuestion = Question::where('is_active', true)
                ->inRandomOrder()
                ->first(['id']);

            if (!$randomQuestion) {
                return response_api(true, 200, 'No questions available', []);
            }

            $randomId = $randomQuestion->id;

            // Build query
            $question = Question::with('answers')
                ->where('is_active', true)
                ->find($randomId);

            if (!$question) {
                return response_api(false, 404, 'Question not found', []);
            }

            return response_api(true, 200, null, new QuestionResource($question));
        } catch (\Exception $e) {
            return response_api(false, 500, 'Server error occurred', []);
        }
    }
}
