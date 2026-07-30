<?php

namespace App\Http\Controllers\Api\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\Question\CreateQuestionRequest;
use App\Http\Requests\Panel\Question\UpdateQuestionRequest;
use App\Repositories\Eloquents\QuestionEloquent;
use Illuminate\Http\Request;

class QuestionController extends Controller
{
    private $question;

    /**
     * @param \App\Repositories\Eloquents\QuestionEloquent $questionEloquent
     */
    public function __construct(QuestionEloquent $questionEloquent)
    {
        $this->question = $questionEloquent;
    }

    public function index(Request $request)
    {
        return $this->question->anyData($request->all());
    }

    public function show($id)
    {
        return $this->question->show($id);
    }

    public function store(CreateQuestionRequest $request)
    {
        return $this->question->create($request);
    }

    public function update(UpdateQuestionRequest $request, $id)
    {
        return $this->question->update($request, $id);
    }

    public function destroy($id)
    {
        return $this->question->delete($id);
    }
}
