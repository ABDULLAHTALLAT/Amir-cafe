<?php

namespace App\Http\Controllers;

use App\Models\OnlineOrder;
use App\Services\OnlineOrderService;
use Illuminate\Http\Request;

/** The delivery person's page, opened from a secret link. It works only while the order is on the way. */
class DriverController extends Controller
{
    public function show(string $token)
    {
        return response()->view('driver', ['order' => $this->find($token)->load('items', 'invoice')])
            ->header('Cache-Control', 'no-store');
    }

    public function location(Request $request, string $token)
    {
        $data = $request->validate(['lat' => 'required|numeric|between:-90,90', 'lng' => 'required|numeric|between:-180,180']);
        $order = $this->find($token);

        // toBase keeps updated_at, so staff screens do not reload on every movement.
        $saved = OnlineOrder::whereKey($order->id)->where('status', 'on_the_way')->toBase()->update([
            'driver_lat' => $data['lat'], 'driver_lng' => $data['lng'], 'driver_seen_at' => now(),
        ]);
        abort_if($order->status !== 'on_the_way' && ! $saved, 410);

        return response()->json(['ok' => true]);
    }

    public function delivered(string $token, OnlineOrderService $orders)
    {
        $orders->advance($this->find($token), 'on_the_way');

        return redirect()->route('driver.show', $token);
    }

    private function find(string $token): OnlineOrder
    {
        return OnlineOrder::where('driver_token', $token)->where('order_type', 'delivery')->firstOrFail();
    }
}
