<?php

namespace App\Http\Controllers\Api\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\Category\CreateCategoryRequest;
use App\Http\Requests\Panel\Category\UpdateCategoryRequest;
use App\Repositories\Eloquents\CategoryEloquent;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    private $category;

    /**
     * @param \App\Repositories\Eloquents\CategoryEloquent $categoryEloquent
     */
    public function __construct(CategoryEloquent $categoryEloquent)
    {
        $this->category = $categoryEloquent;
    }

    public function index(Request $request)
    {
        return $this->category->anyData($request->all());
    }

    public function show($id)
    {
        return $this->category->show($id);
    }

    public function store(CreateCategoryRequest $request)
    {
        return $this->category->create($request);
    }

    public function update(UpdateCategoryRequest $request, $id)
    {
        return $this->category->update($request, $id);
    }

    public function destroy($id)
    {
        return $this->category->delete($id);
    }
}
