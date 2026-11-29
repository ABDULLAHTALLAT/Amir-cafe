<?php

namespace App\Http\Controllers;

use App\Models\OnlineOrder;
use App\Models\Setting;
use App\Services\OnlineOrderService;
use Illuminate\Http\Request;

/** Public side of online orders: sending one and following it. */
class CustomerOrderController extends Controller
{
    public function store(Request $request, OnlineOrderService $orders)
    {
        abort_unless(Setting::shop()['ordering_enabled'] === '1', 403);

        $data = $request->validate([
            'token' => 'required|uuid',
            'items' => 'required|array|min:1|max:30',
            'items.*.id' => 'required|integer|distinct',
            'items.*.quantity' => 'required|integer|min:1|max:20',
            'items.*.note' => 'nullable|string|max:150',
            'order_type' => 'required|in:'.implode(',', OnlineOrder::TYPES),
            'table_number' => 'nullable|required_if:order_type,dine_in|string|max:20',
            'customer_name' => 'nullable|required_unless:order_type,dine_in|string|max:100',
            'customer_phone' => ['nullable', 'required_unless:order_type,dine_in', 'string', 'regex:/^[0-9+ ()-]{8,20}$/'],
            'address' => 'nullable|required_if:order_type,delivery|string|max:200',
            'note' => 'nullable|string|max:200',
        ]);
        $order = $orders->place($data);

        return response()->json(['tracking_url' => route('order.track', $order->tracking, false)]);
    }

    public function track(string $tracking)
    {
        $order = OnlineOrder::with('items', 'invoice')->where('tracking', $tracking)->firstOrFail();

        return view('menu.track', ['order' => $order]);
    }

    /** Polled by the tracking page. Returns no personal details. */
    public function status(string $tracking)
    {
        $order = OnlineOrder::where('tracking', $tracking)->firstOrFail();

        return response()->json([
            'status' => $order->status,
            'label' => __($order->statusKey($order->status)),
            'reason' => $order->reject_reason,
        ])->header('Cache-Control', 'no-store');
    }
}
