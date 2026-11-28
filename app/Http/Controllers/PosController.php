<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Product;
use App\Models\Shift;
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
        $products = Product::with('recipe.ingredient')->where('is_active', true)->orderBy('category_id')->orderBy('id')->get()
            ->map(fn (Product $p) => [
                'id' => $p->id, 'category' => $p->category_id, 'name' => $p->name,
                'search' => mb_strtolower($p->name_ar.' '.$p->name_en), 'image' => $p->imageUrl(),
                'price' => $p->price,
                'stock' => $p->recipe->isEmpty() && $p->track_stock ? $p->stock : null,
                'recipe' => (object) $p->recipe->pluck('quantity', 'ingredient_id')->all(),
            ])->values();

        return view('pos', [
            'categories' => Category::orderBy('id')->get(),
            'products' => $products,
            'ingredients' => (object) Ingredient::pluck('stock', 'id')->all(),
            'shiftMissing' => Shift::enabled() && ! Shift::openFor(auth()->id()),
        ]);
    }

    public function checkout(Request $request, SaleService $sales)
    {
        $data = $request->validate([
            'token' => 'required|uuid',
            'items' => 'required|array|min:1|max:100',
            'items.*.id' => 'required|integer',
            'items.*.quantity' => 'required|integer|min:1|max:999',
            'items.*.note' => 'nullable|string|max:150',
            'order_type' => 'nullable|in:takeaway,dine_in,delivery',
            'table_number' => 'nullable|string|max:20',
            'note' => 'nullable|string|max:200',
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
