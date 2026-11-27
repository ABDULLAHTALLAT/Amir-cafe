<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Services\SaleService;
use Illuminate\Http\Request;

class PosController extends Controller
{
    public function home(Request $request)
    {
        return redirect()->route($request->user()->isAdmin() ? 'dashboard' : 'pos');
    }

    public function index()
    {
        $products = Product::where('is_active', true)->orderBy('category_id')->orderBy('id')->get()
            ->map(fn (Product $p) => [
                'id' => $p->id, 'category' => $p->category_id, 'name' => $p->name,
                'search' => mb_strtolower($p->name_ar.' '.$p->name_en), 'icon' => $p->icon,
                'price' => $p->price, 'stock' => $p->track_stock ? $p->stock : null,
            ])->values();

        return view('pos', ['categories' => Category::orderBy('id')->get(), 'products' => $products]);
    }

    public function checkout(Request $request, SaleService $sales)
    {
        $data = $request->validate([
            'token' => 'required|uuid',
            'items' => 'required|array|min:1|max:100',
            'items.*.id' => 'required|integer',
            'items.*.quantity' => 'required|integer|min:1|max:999',
            'discount' => 'nullable|numeric|min:0|max:1000000',
            'payment_method' => 'required|in:cash,card,wallet',
            'paid' => 'nullable|numeric|min:0|max:10000000',
            'customer_name' => 'nullable|string|max:100',
            'customer_phone' => 'nullable|string|max:30',
        ]);

        $invoice = $sales->checkout($data, $request->user());

        return response()->json([
            'number' => $invoice->number,
            'change' => $invoice->change_due,
            'receipt_url' => route('invoices.receipt', $invoice),
        ]);
    }
}
