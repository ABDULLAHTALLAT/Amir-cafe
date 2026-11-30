<?php

namespace App\Http\Controllers;

use App\Models\OnlineOrder;
use App\Models\Setting;
use App\Services\OnlineOrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Public side of online orders: sending one and following it. */
class CustomerOrderController extends Controller
{
    public function store(Request $request, OnlineOrderService $orders)
    {
        abort_unless(Setting::shop()['ordering_enabled'] === '1', 403);

        if (! $customer = Auth::guard('customer')->user()) {
            return response()->json(['login_url' => route('account', ['next' => 'cart'], false)], 401);
        }

        $data = $request->validate([
            'token' => 'required|uuid',
            'items' => 'required|array|min:1|max:30',
            'items.*.id' => 'required|integer|distinct',
            'items.*.quantity' => 'required|integer|min:1|max:20',
            'items.*.note' => 'nullable|string|max:150',
            'order_type' => 'required|in:'.implode(',', OnlineOrder::TYPES),
            'table_number' => 'nullable|required_if:order_type,dine_in|string|max:20',
            'address' => 'nullable|required_if:order_type,delivery|string|max:200',
            'lat' => 'nullable|numeric|between:-90,90',
            'lng' => 'nullable|required_with:lat|numeric|between:-180,180',
            'note' => 'nullable|string|max:200',
        ]);
        $order = $orders->place($data, $customer);

        return response()->json(['tracking_url' => route('order.track', $order->tracking, false)]);
    }

    public function track(string $tracking)
    {
        $order = OnlineOrder::with('items', 'invoice')->where('tracking', $tracking)->firstOrFail();
        if ($order->customer_id && ! Auth::guard('customer')->check()) {
            return redirect()->route('account');
        }
        $this->mustOwn($order);

        return view('menu.track', ['order' => $order]);
    }

    /** Polled by the tracking page. */
    public function status(string $tracking)
    {
        $order = OnlineOrder::where('tracking', $tracking)->firstOrFail();
        $this->mustOwn($order);

        return response()->json([
            'status' => $order->status,
            'label' => __($order->statusKey($order->status)),
            'reason' => $order->reject_reason,
            'timing' => $order->timing(),
            'eta' => $order->etaMinutes(),
            'driver' => $order->driver(),
        ])->header('Cache-Control', 'no-store');
    }

    /** The page shows an address and the delivery person's position, so only the customer who ordered may see it. */
    private function mustOwn(OnlineOrder $order): void
    {
        // Orders made before accounts existed have no owner and stay reachable by their secret link.
        abort_if($order->customer_id && $order->customer_id !== Auth::guard('customer')->id(), 404);
    }
}
