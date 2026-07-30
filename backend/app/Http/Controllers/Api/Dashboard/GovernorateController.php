<?php

namespace App\Http\Controllers\Api\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\Governorate\CreateGovernorateRequest;
use App\Http\Requests\Panel\Governorate\UpdateGovernorateRequest;
use App\Repositories\Eloquents\GovernorateEloquent;
use Illuminate\Http\Request;

class GovernorateController extends Controller
{
    private $governorate;

    /**
     * @param \App\Repositories\Eloquents\GovernorateEloquent $governorateEloquent
     */
    public function __construct(GovernorateEloquent $governorateEloquent)
    {
        $this->governorate = $governorateEloquent;
    }

    public function index(Request $request)
    {
        return $this->governorate->anyData($request->all());
    }

    public function show($id)
    {
        return $this->governorate->show($id);
    }

    public function store(CreateGovernorateRequest $request)
    {
        return $this->governorate->create($request);
    }

    public function update(UpdateGovernorateRequest $request, $id)
    {
        return $this->governorate->update($request, $id);
    }

    public function destroy($id)
    {
        return $this->governorate->delete($id);
    }
}
