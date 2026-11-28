<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Models\IngredientMovement;
use App\Services\IngredientStockService;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class IngredientController extends Controller
{
    public function index(Request $request)
    {
        $kind = $request->string('kind')->toString();

        return view('ingredients.index', [
            'ingredients' => Ingredient::when($kind, fn ($q) => $q->where('kind', $kind))->orderBy('kind')->orderBy('id')->get(),
            'movements' => IngredientMovement::with('ingredient', 'user')->latest('id')->limit(40)->get(),
            'value' => Ingredient::all()->sum(fn (Ingredient $i) => $i->costOf(max(0, $i->stock))),
        ]);
    }

    public function create()
    {
        return view('ingredients.form', ['ingredient' => new Ingredient(['kind' => 'bean', 'unit' => 'g'])]);
    }

    public function store(Request $request, IngredientStockService $stock)
    {
        $data = $this->validated($request);
        $data['unit'] = $request->validate(['unit' => 'required|in:'.implode(',', Ingredient::UNITS)])['unit'];
        $opening = (float) ($request->validate(['opening_stock' => 'nullable|numeric|min:0|max:1000000'])['opening_stock'] ?? 0);

        DB::transaction(function () use ($data, $opening, $stock, $request) {
            $factor = Ingredient::factorFor($data['unit']);
            $data['low_stock_at'] = (int) round($data['low_stock_at'] * $factor);
            $ingredient = Ingredient::create($data + ['stock' => 0]);
            if ($opening > 0) {
                $stock->move($ingredient, (int) round($opening * $factor), 'opening', $request->user()->id);
            }
        });

        return redirect()->route('ingredients.index')->with('ok', __('Saved successfully'));
    }

    public function edit(Ingredient $ingredient)
    {
        return view('ingredients.form', compact('ingredient'));
    }

    /** The unit is fixed after creation because recipes and history depend on it. */
    public function update(Request $request, Ingredient $ingredient)
    {
        $data = $this->validated($request);
        $data['low_stock_at'] = (int) round($data['low_stock_at'] * $ingredient->factor());
        $ingredient->update($data);

        return redirect()->route('ingredients.index')->with('ok', __('Saved successfully'));
    }

    public function destroy(Ingredient $ingredient)
    {
        if ($ingredient->recipeItems()->exists() || $ingredient->movements()->where('type', 'sale')->exists()) {
            return back()->withErrors(['ingredient' => __('This ingredient is used in recipes or sales')]);
        }
        $ingredient->delete();

        return back()->with('ok', __('Deleted'));
    }

    public function adjust(Request $request, Ingredient $ingredient, IngredientStockService $stock)
    {
        $data = $request->validate([
            'type' => 'required|in:waste,count',
            'quantity' => 'required|numeric|min:0|max:1000000',
            'note' => 'nullable|string|max:200',
        ]);

        DB::transaction(function () use ($data, $ingredient, $stock, $request) {
            $locked = Ingredient::lockForUpdate()->findOrFail($ingredient->id);
            $quantity = (int) round($data['quantity'] * $locked->factor());
            $delta = $data['type'] === 'waste' ? -$quantity : $quantity - $locked->stock;
            if ($delta !== 0) {
                $stock->move($locked, $delta, $data['type'], $request->user()->id, $data['note'] ?? null);
            }
        });

        return back()->with('ok', __('Stock updated'));
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name_ar' => 'required|string|max:100',
            'name_en' => 'required|string|max:100',
            'kind' => 'required|in:'.implode(',', Ingredient::KINDS),
            'low_stock_at' => 'required|numeric|min:0|max:1000000',
            'cost_per_unit' => 'required|numeric|min:0|max:1000000',
        ]);
        $data['cost_per_unit'] = Money::toCents($data['cost_per_unit']);

        return $data;
    }
}
