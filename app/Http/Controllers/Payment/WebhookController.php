<?php

namespace App\Http\Controllers\Payment;

use App\Http\Controllers\Controller;
use App\Services\Payment\MyfatoorahService;
use Illuminate\Http\Request;

class WebhookController extends Controller
{
    public function __construct(protected MyfatoorahService $myfatoorahService) {}


    public function success(Request $request)
    {
        $orderId = (int) $request->query('order_id', 0);

        $order = \App\Models\Order::query()
            ->where('id', $orderId)
            ->firstOrFail();

        $paymentId = $request->query('paymentId') ?? $request->query('Id');
        $this->myfatoorahService->validate($order, $paymentId);
        $order->refresh();

        $frontend = 'https://trendy-hair.vercel.app/?orderId=' . $order->id . '&status=success&paymentStatus=' . $order->payment_status;
        return redirect()->to($frontend);
        // return view('success');
    }

    public function error(Request $request)
    {
        $orderId = (int) $request->query('order_id', 0);

        $order = \App\Models\Order::query()
            ->where('id', $orderId)
            ->firstOrFail();

        $paymentId = $request->query('paymentId') ?? $request->query('Id');
        $this->myfatoorahService->error($order, $paymentId);
        $order->refresh();

        $frontend = 'https://trendy-hair.vercel.app/?orderId=' . $order->id . '&status=failed&paymentStatus=' . $order->payment_status;
        return redirect()->to($frontend);
    }
}
