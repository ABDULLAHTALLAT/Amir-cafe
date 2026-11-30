<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Facades\Auth;

/**
 * The public menu customers open on their phones. It never exposes costs or ingredient quantities;
 * the stock count shows only as the order limit when fewer than 20 pieces are left.
 */
class MenuController extends Controller
{
    private const SIZES = ['single' => [' سنجل', ' Single'], 'double' => [' دبل', ' Double']];

    public function index()
    {
        $categories = Category::with(['products' => fn ($q) => $q->where('is_active', true)->orderBy('id')->with('recipe.ingredient')])
            ->orderBy('id')->get();

        $sections = $categories->filter(fn ($c) => $c->products->isNotEmpty())
            ->map(fn (Category $c) => ['id' => $c->id, 'name_ar' => $c->name_ar, 'name_en' => $c->name_en, 'dishes' => $this->dishes($c->products)])
            ->values();

        // Everything the detail window and the cart need, keyed by product id.
        $items = [];
        foreach ($sections as $section) {
            foreach ($section['dishes'] as $key => $dish) {
                foreach ($dish['options'] as $option) {
                    $items[$option['id']] = [
                        'dish' => $section['id'].'-'.$key, 'size' => $option['size'] ? __('size.'.$option['size']) : '',
                        'price' => $option['price'], 'available' => $option['available'], 'max' => $option['max'],
                    ];
                }
            }
        }

        return view('menu.index', ['sections' => $sections, 'items' => (object) $items, 'customer' => Auth::guard('customer')->user()]);
    }

    /** Joins "Latte Single" and "Latte Double" into one dish with two prices, like a printed menu. */
    private function dishes($products): array
    {
        $dishes = [];
        foreach ($products as $product) {
            [$ar, $en, $size] = $this->splitSize($product);
            $key = $en.'|'.$ar;
            $dishes[$key] ??= [
                'name_ar' => $ar, 'name_en' => $en, 'image' => $product->imageUrl(),
                'description' => app()->getLocale() === 'ar' ? $product->description_ar : $product->description_en,
                // Ingredient names only: quantities and stock stay private.
                'contains' => $product->recipe->map(fn ($r) => $r->ingredient->name)->values()->all(),
                'options' => [],
            ];
            $left = $product->available();
            $dishes[$key]['options'][] = [
                'id' => $product->id, 'size' => $size, 'price' => $product->price,
                'available' => $left !== 0,
                // At most 20 of one item per order, and the real number only when fewer than that are left.
                'max' => $left === null ? 20 : min(20, $left),
            ];
        }

        return array_values($dishes);
    }

    private function splitSize(Product $product): array
    {
        foreach (self::SIZES as $size => [$ar, $en]) {
            if (str_ends_with($product->name_en, $en) && str_ends_with($product->name_ar, $ar)) {
                return [mb_substr($product->name_ar, 0, -mb_strlen($ar)), substr($product->name_en, 0, -strlen($en)), $size];
            }
        }

        return [$product->name_ar, $product->name_en, null];
    }
}
