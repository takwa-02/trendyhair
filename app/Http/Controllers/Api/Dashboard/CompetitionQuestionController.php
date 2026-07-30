<?php

namespace App\Http\Controllers\Api\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\CompetitionQuestion\CreateCompetitionQuestionRequest;
use App\Http\Requests\Panel\CompetitionQuestion\UpdateCompetitionQuestionRequest;
use App\Repositories\Eloquents\CompetitionQuestionEloquent;
use Illuminate\Http\Request;

class CompetitionQuestionController extends Controller
{
    private CompetitionQuestionEloquent $competitionQuestion;

    public function __construct(CompetitionQuestionEloquent $competitionQuestionEloquent)
    {
        $this->competitionQuestion = $competitionQuestionEloquent;
    }

    public function index(Request $request)
    {
        return $this->competitionQuestion->anyData($request->all());
    }

    public function show($id)
    {
        return $this->competitionQuestion->show($id);
    }

    public function store(CreateCompetitionQuestionRequest $request)
    {
        return $this->competitionQuestion->create($request);
    }

    public function update(UpdateCompetitionQuestionRequest $request, $id)
    {
        return $this->competitionQuestion->update($request, $id);
    }

    public function destroy($id)
    {
        return $this->competitionQuestion->delete($id);
    }
}
