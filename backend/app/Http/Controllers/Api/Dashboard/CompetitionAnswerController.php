<?php

namespace App\Http\Controllers\Api\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\CompetitionAnswer\CreateCompetitionAnswerRequest;
use App\Http\Requests\Panel\CompetitionAnswer\UpdateCompetitionAnswerRequest;
use App\Repositories\Eloquents\CompetitionAnswerEloquent;
use Illuminate\Http\Request;

class CompetitionAnswerController extends Controller
{
    private CompetitionAnswerEloquent $competitionAnswer;

    public function __construct(CompetitionAnswerEloquent $competitionAnswerEloquent)
    {
        $this->competitionAnswer = $competitionAnswerEloquent;
    }

    public function index(Request $request)
    {
        return $this->competitionAnswer->anyData($request->all());
    }

    public function show($id)
    {
        return $this->competitionAnswer->show($id);
    }

    public function store(CreateCompetitionAnswerRequest $request)
    {
        return $this->competitionAnswer->create($request);
    }

    public function update(UpdateCompetitionAnswerRequest $request, $id)
    {
        return $this->competitionAnswer->update($request, $id);
    }

    public function destroy($id)
    {
        return $this->competitionAnswer->delete($id);
    }
}
