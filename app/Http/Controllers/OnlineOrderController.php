<?php

namespace App\Http\Controllers;

use App\Models\OnlineOrder;
use App\Models\Setting;
use App\Services\OnlineOrderService;
use App\Support\Phone;
use Illuminate\Http\Request;

/** Staff side of online orders. */
class OnlineOrderController extends Controller
{
    public function index()
    {
        $active = OnlineOrder::with('items.product.category', 'invoice', 'customer')->whereIn('status', OnlineOrder::ACTIVE)->orderBy('id')->get();

        return view('online-orders', [
            // New orders first, then the ones being prepared, oldest first in each group.
            'orders' => $active->sortBy(fn ($o) => [$o->status === 'pending' ? 0 : 1, $o->id])->values(),
            'pending' => $active->where('status', 'pending'),
            'working' => $active->where('status', '!=', 'pending'),
            'finished' => OnlineOrder::whereNotIn('status', OnlineOrder::ACTIVE)->whereDate('updated_at', today())->latest('updated_at')->limit(30)->get(),
            'signature' => $this->signature(),
            // Offered while typing, so a regular delivery person is picked in one tap.
            'drivers' => OnlineOrder::whereNotNull('driver_name')->latest('id')->limit(50)->get(['driver_name', 'driver_phone'])->unique('driver_phone'),
            'driverBase' => $this->driverBase(),
        ]);
    }

    /** Polled by every staff screen to ring when a new order arrives. */
    public function feed()
    {
        $latest = OnlineOrder::where('status', 'pending')->latest('id')->first();

        return response()->json([
            'pending' => OnlineOrder::where('status', 'pending')->count(),
            'latest' => $latest ? [
                'id' => $latest->id,
                'text' => $latest->number().' — '.__('order.'.$latest->order_type)
                    .($latest->table_number ? ' — '.__('Table').' '.$latest->table_number : ''),
            ] : null,
            'signature' => $this->signature(),
        ])->header('Cache-Control', 'no-store');
    }

    public function accept(Request $request, OnlineOrder $order, OnlineOrderService $orders)
    {
        $data = $request->validate(['payment_method' => 'required|in:cash,card,wallet', 'prep_minutes' => 'nullable|integer|min:1|max:180']);
        $orders->accept($order, $request->user(), $data['payment_method'], isset($data['prep_minutes']) ? (int) $data['prep_minutes'] : null);

        return back()->with('ok', __('Order accepted and invoice created'));
    }

    public function advance(Request $request, OnlineOrder $order, OnlineOrderService $orders)
    {
        if ($request->filled('driver_phone')) {
            $request->merge(['driver_phone' => Phone::normalize($request->input('driver_phone'))]);
        }
        $data = $request->validate([
            'from' => 'required|in:preparing,ready,on_the_way',
            'driver_name' => 'nullable|string|max:100',
            'driver_phone' => ['nullable', 'regex:'.Phone::PATTERN],
            'delivery_minutes' => 'nullable|integer|min:1|max:180',
        ]);
        $orders->advance($order, $data['from'], $data);

        return back()->with('ok', __('The customer was updated'));
    }

    public function reject(Request $request, OnlineOrder $order, OnlineOrderService $orders)
    {
        $data = $request->validate(['reason' => 'required|string|max:200']);
        $orders->reject($order, $request->user(), $data['reason']);

        return back()->with('ok', __('Order rejected'));
    }

    /** The address the delivery person's phone can open: the public menu address when one is saved. */
    private function driverBase(): string
    {
        $menu = Setting::shop()['menu_url'];

        return $menu ? preg_replace('~/menu/?(\?.*)?$~', '', $menu) : rtrim(url('/'), '/');
    }

    /** Changes whenever any order is added or updated. */
    private function signature(): string
    {
        return OnlineOrder::count().'-'.OnlineOrder::max('updated_at').'-'
            .OnlineOrder::selectRaw('status, count(*) as c')->groupBy('status')->orderBy('status')->pluck('c', 'status')->toJson();
    }
}
