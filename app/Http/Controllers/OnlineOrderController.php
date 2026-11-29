<?php

namespace App\Http\Controllers;

use App\Models\OnlineOrder;
use App\Services\OnlineOrderService;
use Illuminate\Http\Request;

/** Staff side of online orders. */
class OnlineOrderController extends Controller
{
    public function index()
    {
        $active = OnlineOrder::with('items', 'invoice')->whereIn('status', OnlineOrder::ACTIVE)->orderBy('id')->get();

        return view('online-orders', [
            'pending' => $active->where('status', 'pending'),
            'working' => $active->where('status', '!=', 'pending'),
            'finished' => OnlineOrder::whereNotIn('status', OnlineOrder::ACTIVE)->whereDate('updated_at', today())->latest('updated_at')->limit(30)->get(),
            'signature' => $this->signature(),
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
        $data = $request->validate(['payment_method' => 'required|in:cash,card,wallet']);
        $orders->accept($order, $request->user(), $data['payment_method']);

        return back()->with('ok', __('Order accepted and invoice created'));
    }

    public function advance(Request $request, OnlineOrder $order, OnlineOrderService $orders)
    {
        $data = $request->validate(['from' => 'required|in:preparing,ready,on_the_way']);
        $orders->advance($order, $data['from']);

        return back()->with('ok', __('The customer was updated'));
    }

    public function reject(Request $request, OnlineOrder $order, OnlineOrderService $orders)
    {
        $data = $request->validate(['reason' => 'required|string|max:200']);
        $orders->reject($order, $request->user(), $data['reason']);

        return back()->with('ok', __('Order rejected'));
    }

    /** Changes whenever any order is added or updated. */
    private function signature(): string
    {
        return OnlineOrder::count().'-'.OnlineOrder::max('updated_at').'-'
            .OnlineOrder::selectRaw('status, count(*) as c')->groupBy('status')->orderBy('status')->pluck('c', 'status')->toJson();
    }
}
