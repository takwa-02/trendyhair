<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Repositories\Eloquents\ProductEloquent;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    protected $product;

    public function __construct(ProductEloquent $product)
    {
        $this->product = $product;
    }

    public function index(Request $request)
    {
        return $this->product->index($request);
    }

    public function show($id)
    {
        return $this->product->show($id);
    }

    public function byCategory(Request $request, $categoryId)
    {
        return $this->product->byCategory($request, $categoryId);
    }

    public function byBrand(Request $request, $brandId)
    {
        return $this->product->byBrand($request, $brandId);
    }

    public function toggleFavorite($productId)
    {
        return $this->product->toggleFavorite($productId);
    }

    public function favorites(Request $request)
    {
        return $this->product->favorites($request);
    }
}

