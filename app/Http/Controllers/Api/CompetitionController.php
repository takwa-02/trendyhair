<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Competition\SubmitCompetitionAttemptRequest;
use App\Repositories\Eloquents\CompetitionEloquent;

class CompetitionController extends Controller
{
    public function __construct(private CompetitionEloquent $competition)
    {
    }

    public function settings()
    {
        return response_api(true, 200, null, $this->competition->settings());
    }

    public function stages()
    {
        return $this->competition->stages();
    }

    public function stageQuestions(int $id)
    {
        return $this->competition->stageQuestions($id);
    }

    public function start(int $id)
    {
        return $this->competition->start($id, authApiId());
    }

    public function attemptQuestions(int $id)
    {
        return $this->competition->attemptQuestions($id, authApiId());
    }

    public function submit(SubmitCompetitionAttemptRequest $request, int $id)
    {
        return $this->competition->submit($id, authApiId(), $request->answers);
    }
}
