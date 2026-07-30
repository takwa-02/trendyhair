<?php

namespace App\Http\Controllers\Api\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\Brand\CreateBrandRequest;
use App\Http\Requests\Panel\Brand\UpdateBrandRequest;
use App\Repositories\Eloquents\BrandEloquent;
use Illuminate\Http\Request;

class BrandController extends Controller
{
    private $brand;

    /**
     * @param \App\Repositories\Eloquents\BrandEloquent $brandEloquent
     */
    public function __construct(BrandEloquent $brandEloquent)
    {
        $this->brand = $brandEloquent;
    }

    public function index(Request $request)
    {
        return $this->brand->anyData($request->all());
    }

    public function show($id)
    {
        return $this->brand->show($id);
    }

    public function store(CreateBrandRequest $request)
    {
        return $this->brand->create($request);
    }

    public function update(UpdateBrandRequest $request, $id)
    {
        return $this->brand->update($request, $id);
    }

    public function destroy($id)
    {
        return $this->brand->delete($id);
    }
}
