<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Services\PurchaseService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PurchaseController extends Controller
{
    public function index()
    {
        return view('purchases.index', ['purchases' => Purchase::with('supplier', 'user')->latest('id')->paginate(25)]);
    }

    public function create(Request $request)
    {
        return view('purchases.form', [
            'token' => $request->old('token', (string) Str::uuid()),
            'suppliers' => Supplier::orderBy('name')->get(),
            'ingredients' => Ingredient::orderBy('kind')->orderBy('id')->get(),
            'products' => Product::where('track_stock', true)->where('is_active', true)->orderBy('id')->get(),
        ]);
    }

    public function store(Request $request, PurchaseService $purchases)
    {
        // Empty rows in the form are ignored.
        $request->merge(['lines' => array_values(array_filter((array) $request->input('lines'), fn ($l) => ! empty($l['target'])))]);
        $data = $request->validate([
            'token' => 'required|uuid',
            'supplier_id' => 'nullable|exists:suppliers,id',
            'purchased_at' => 'required|date|before_or_equal:today',
            'note' => 'nullable|string|max:200',
            'lines' => 'required|array|min:1|max:30',
            'lines.*.target' => ['required', 'regex:/^(ingredient|product):\d+$/'],
            'lines.*.quantity' => 'required|numeric|gt:0|max:100000',
            'lines.*.total' => 'required|numeric|min:0|max:10000000',
        ]);
        $purchase = $purchases->receive($data, $request->user());

        return redirect()->route('purchases.show', $purchase)->with('ok', __('Saved successfully'));
    }

    public function show(Purchase $purchase)
    {
        return view('purchases.show', ['purchase' => $purchase->load('items', 'supplier', 'user')]);
    }
}
