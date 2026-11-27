<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\StockService;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $products = Product::with('category')
            ->when($request->string('q')->toString(), fn ($q, $t) => $q->where(fn ($w) => $w
                ->where('name_ar', 'like', "%{$t}%")->orWhere('name_en', 'like', "%{$t}%")))
            ->orderBy('category_id')->orderBy('id')->paginate(30)->withQueryString();

        return view('products.index', compact('products'));
    }

    public function create()
    {
        return view('products.form', [
            'product' => new Product(['icon' => '☕', 'track_stock' => true, 'is_active' => true, 'low_stock_at' => 10]),
            'categories' => Category::orderBy('id')->get(),
        ]);
    }

    public function store(Request $request, StockService $stock)
    {
        $data = $this->validated($request);
        $request->validate(['opening_stock' => 'nullable|integer|min:0|max:1000000']);
        $opening = $request->integer('opening_stock');

        DB::transaction(function () use ($data, $opening, $stock, $request) {
            $product = Product::create($data + ['stock' => 0]);
            if ($product->track_stock && $opening > 0) {
                $stock->move($product, $opening, 'opening', $request->user()->id);
            }
        });

        return redirect()->route('products.index')->with('ok', __('Saved successfully'));
    }

    public function edit(Product $product)
    {
        return view('products.form', ['product' => $product, 'categories' => Category::orderBy('id')->get()]);
    }

    public function update(Request $request, Product $product)
    {
        $product->update($this->validated($request));

        return redirect()->route('products.index')->with('ok', __('Saved successfully'));
    }

    /** Old invoices keep their own copy of names and prices, so deleting is safe. */
    public function destroy(Product $product)
    {
        if ($product->movements()->where('type', 'sale')->exists()) {
            $product->update(['is_active' => false]);

            return back()->with('ok', __('Product has sales, so it was hidden instead of deleted'));
        }
        $product->delete();

        return back()->with('ok', __('Deleted'));
    }

    public function storeCategory(Request $request)
    {
        Category::create($request->validate(['name_ar' => 'required|string|max:60', 'name_en' => 'required|string|max:60']));

        return back()->with('ok', __('Saved successfully'));
    }

    public function inventory()
    {
        return view('inventory', [
            'products' => Product::where('track_stock', true)->where('is_active', true)->orderByRaw('stock > low_stock_at')->orderBy('stock')->get(),
            'movements' => StockMovement::with('product', 'user')->latest('id')->limit(50)->get(),
            'value' => (int) Product::where('track_stock', true)->where('is_active', true)->sum(DB::raw('stock * cost')),
        ]);
    }

    public function adjust(Request $request, Product $product, StockService $stock)
    {
        $data = $request->validate([
            'type' => 'required|in:purchase,waste,count',
            'quantity' => 'required|integer|min:0|max:1000000',
            'note' => 'nullable|string|max:200',
        ]);
        abort_unless($product->track_stock, 422);

        DB::transaction(function () use ($data, $product, $stock, $request) {
            $qty = (int) $data['quantity'];
            $delta = match ($data['type']) {
                'purchase' => $qty,
                'waste' => -$qty,
                'count' => $qty - (int) Product::whereKey($product->id)->lockForUpdate()->value('stock'),
            };
            if ($delta !== 0) {
                $stock->move($product, $delta, $data['type'], $request->user()->id, $data['note'] ?? null);
            }
        });

        return back()->with('ok', __('Stock updated'));
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'name_ar' => 'required|string|max:100',
            'name_en' => 'required|string|max:100',
            'icon' => 'required|string|max:8',
            'price' => 'required|numeric|min:0|max:1000000',
            'cost' => 'nullable|numeric|min:0|max:1000000',
            'low_stock_at' => 'required|integer|min:0|max:1000000',
        ]);

        return array_merge($data, [
            'price' => Money::toCents($data['price']),
            'cost' => Money::toCents($data['cost'] ?? 0),
            'track_stock' => $request->boolean('track_stock'),
            'is_active' => $request->boolean('is_active'),
        ]);
    }
}
