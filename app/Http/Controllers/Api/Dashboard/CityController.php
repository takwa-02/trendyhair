<?php

namespace App\Http\Controllers\Api\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\City\CreateCityRequest;
use App\Http\Requests\Panel\City\UpdateCityRequest;
use App\Repositories\Eloquents\CityEloquent;
use Illuminate\Http\Request;

class CityController extends Controller
{
    private $city;

    /**
     * @param \App\Repositories\Eloquents\CityEloquent $cityEloquent
     */
    public function __construct(CityEloquent $cityEloquent)
    {
        $this->city = $cityEloquent;
    }

    public function index(Request $request)
    {
        return $this->city->anyData($request->all());
    }

    public function show($id)
    {
        return $this->city->show($id);
    }

    public function store(CreateCityRequest $request)
    {
        return $this->city->create($request);
    }

    public function update(UpdateCityRequest $request, $id)
    {
        return $this->city->update($request, $id);
    }

    public function destroy($id)
    {
        return $this->city->delete($id);
    }
}
