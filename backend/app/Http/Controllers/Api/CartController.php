<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Cart\AddCartItemRequest;
use App\Http\Requests\Api\Cart\ApplyCouponRequest;
use App\Repositories\Eloquents\CartEloquent;
use Illuminate\Http\Request;

class CartController extends Controller
{

    protected $cart;

    public function __construct(CartEloquent $cart)
    {
        $this->cart = $cart;
    }

    public function index(Request $request)
    {
        return $this->cart->index($request);
    }


    public function addItem(AddCartItemRequest $request)
    {
        return $this->cart->addItem($request);
    }

    public function removeItem(Request $request, $cartItemId)
    {
        return $this->cart->removeItem($request, $cartItemId);
    }

    public function applyCoupon(ApplyCouponRequest $request)
    {
        return $this->cart->applyCoupon($request);
    }

    public function removeCoupon()
    {
        return $this->cart->removeCoupon();
    }
}
