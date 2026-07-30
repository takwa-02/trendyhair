<?php

namespace App\Http\Controllers\Api\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\CompetitionStage\CreateCompetitionStageRequest;
use App\Http\Requests\Panel\CompetitionStage\UpdateCompetitionStageRequest;
use App\Repositories\Eloquents\CompetitionStageEloquent;
use Illuminate\Http\Request;

class CompetitionStageController extends Controller
{
    private CompetitionStageEloquent $competitionStage;

    public function __construct(CompetitionStageEloquent $competitionStageEloquent)
    {
        $this->competitionStage = $competitionStageEloquent;
    }

    public function index(Request $request)
    {
        return $this->competitionStage->anyData($request->all());
    }

    public function show($id)
    {
        return $this->competitionStage->show($id);
    }

    public function store(CreateCompetitionStageRequest $request)
    {
        return $this->competitionStage->create($request);
    }

    public function update(UpdateCompetitionStageRequest $request, $id)
    {
        return $this->competitionStage->update($request, $id);
    }

    public function destroy($id)
    {
        return $this->competitionStage->delete($id);
    }
}
