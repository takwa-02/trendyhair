<?php

namespace App\Http\Controllers\Api\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\Order\ChangeStatusOrderRequest;
use App\Repositories\Eloquents\OrderEloquent;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    private $order;

    /**
     * @param \App\Repositories\Eloquents\OrderEloquent $orderEloquent
     */
    public function __construct(OrderEloquent $orderEloquent)
    {
        $this->order = $orderEloquent;
    }

    public function index(Request $request)
    {
        return $this->order->index($request->all());
    }

    public function show($id)
    {
        return $this->order->show($id);
    }

    public function changeStatus(ChangeStatusOrderRequest $request, $id)
    {
        return $this->order->changeStatus($request, $id);
    }
}

