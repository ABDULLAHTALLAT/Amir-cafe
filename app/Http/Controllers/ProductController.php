<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\StockService;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $products = Product::with('category', 'recipe.ingredient')
            ->when($request->integer('category'), fn ($q, $c) => $q->where('category_id', $c))
            ->when($request->string('q')->toString(), fn ($q, $t) => $q->where(fn ($w) => $w
                ->where('name_ar', 'like', "%{$t}%")->orWhere('name_en', 'like', "%{$t}%")))
            ->orderBy('category_id')->orderBy('id')->paginate(30)->withQueryString();

        return view('products.index', ['products' => $products, 'categories' => Category::orderBy('id')->get()]);
    }

    public function create()
    {
        return view('products.form', [
            'product' => new Product(['icon' => '☕', 'track_stock' => true, 'is_active' => true, 'low_stock_at' => 10]),
            'categories' => Category::orderBy('id')->get(),
            'ingredients' => Ingredient::orderBy('kind')->orderBy('id')->get(),
        ]);
    }

    public function store(Request $request, StockService $stock)
    {
        $data = $this->validated($request);
        $recipe = $this->recipe($request);
        $request->validate(['opening_stock' => 'nullable|integer|min:0|max:1000000']);
        $opening = $request->integer('opening_stock');

        if ($image = $this->uploadImage($request)) {
            $data['image'] = $image;
        }
        DB::transaction(function () use ($data, $recipe, $opening, $stock, $request) {
            $product = Product::create(array_merge($data, $recipe ? ['track_stock' => false] : [], ['stock' => 0]));
            $product->recipe()->createMany($recipe);
            if ($product->track_stock && $opening > 0) {
                $stock->move($product, $opening, 'opening', $request->user()->id);
            }
        });

        return redirect()->route('products.index')->with('ok', __('Saved successfully'));
    }

    public function edit(Product $product)
    {
        return view('products.form', [
            'product' => $product->load('recipe'),
            'categories' => Category::orderBy('id')->get(),
            'ingredients' => Ingredient::orderBy('kind')->orderBy('id')->get(),
        ]);
    }

    public function update(Request $request, Product $product)
    {
        $data = $this->validated($request);
        $recipe = $this->recipe($request);
        $old = $product->image;
        if ($image = $this->uploadImage($request)) {
            $data['image'] = $image;
        }
        DB::transaction(function () use ($product, $data, $recipe) {
            $product->update(array_merge($data, $recipe ? ['track_stock' => false] : []));
            $product->recipe()->delete();
            $product->recipe()->createMany($recipe);
        });
        if ($image) {
            $this->deleteUpload($old);
        }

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
        $this->deleteUpload($product->image);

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

    private function uploadImage(Request $request): ?string
    {
        $request->validate(['image' => 'nullable|file|mimes:png,jpg,jpeg,webp|max:3072']);
        if (! $file = $request->file('image')) {
            return null;
        }
        $name = Str::random(24).'.'.$file->guessExtension();
        $file->move(public_path('uploads/products'), $name);

        return 'uploads/products/'.$name;
    }

    /** Only uploaded files are removed; the sample pictures stay. */
    private function deleteUpload(?string $path): void
    {
        if ($path && str_starts_with($path, 'uploads/products/')) {
            File::delete(public_path($path));
        }
    }

    /** @return array<int, array{ingredient_id: int, quantity: int}> */
    private function recipe(Request $request): array
    {
        // Empty rows in the form are ignored.
        $request->merge(['recipe' => array_values(array_filter((array) $request->input('recipe'), fn ($r) => ! empty($r['ingredient_id'])))]);
        $data = $request->validate([
            'recipe' => 'nullable|array|max:15',
            'recipe.*.ingredient_id' => 'nullable|distinct|exists:ingredients,id',
            'recipe.*.quantity' => 'nullable|required_with:recipe.*.ingredient_id|integer|min:1|max:100000',
        ]);

        return collect($data['recipe'] ?? [])
            ->filter(fn ($row) => ! empty($row['ingredient_id']))
            ->map(fn ($row) => ['ingredient_id' => (int) $row['ingredient_id'], 'quantity' => (int) $row['quantity']])
            ->values()->all();
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'name_ar' => 'required|string|max:100',
            'name_en' => 'required|string|max:100',
            'icon' => 'nullable|string|max:8',
            'description_ar' => 'nullable|string|max:300',
            'description_en' => 'nullable|string|max:300',
            'price' => 'required|numeric|min:0|max:1000000',
            'cost' => 'nullable|numeric|min:0|max:1000000',
            'low_stock_at' => 'required|integer|min:0|max:1000000',
        ]);

        if (empty($data['icon'])) {
            unset($data['icon']);
        }

        return array_merge($data, [
            'price' => Money::toCents($data['price']),
            'cost' => Money::toCents($data['cost'] ?? 0),
            'track_stock' => $request->boolean('track_stock'),
            'is_active' => $request->boolean('is_active'),
        ]);
    }
}
