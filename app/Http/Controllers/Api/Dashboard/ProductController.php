<?php

namespace App\Http\Controllers\Api\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\Product\CreateProductRequest;
use App\Http\Requests\Panel\Product\UpdateProductRequest;
use App\Repositories\Eloquents\ProductEloquent;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    private $product;

    /**
     * @param \App\Repositories\Eloquents\ProductEloquent $productEloquent
     */
    public function __construct(ProductEloquent $productEloquent)
    {
        $this->product = $productEloquent;
    }

    public function index(Request $request)
    {
        return $this->product->anyData($request->all());
    }

    public function show($id)
    {
        return $this->product->showDash($id);
    }

    public function store(CreateProductRequest $request)
    {
        return $this->product->create($request);
    }

    public function update(UpdateProductRequest $request, $id)
    {
        return $this->product->update($request, $id);
    }

    public function destroy($id)
    {
        return $this->product->delete($id);
    }
}
