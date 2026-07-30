<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Repositories\Eloquents\OrderEloquent;
use Illuminate\Http\Request;

class OrderController extends Controller
{

    protected $order;

    public function __construct(OrderEloquent $order)
    {
        $this->order = $order;
    }

    public function index(Request $request)
    {
        return $this->order->index($request, authApiId());
    }

    public function store(Request $request)
    {
        return $this->order->store($request);
    }

    public function show($id)
    {
        return $this->order->show($id, authApiId());
    }
}
