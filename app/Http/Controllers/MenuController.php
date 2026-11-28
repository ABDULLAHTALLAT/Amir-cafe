<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;

/** The public menu customers open on their phones. It never exposes stock numbers or costs. */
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

        return view('menu.index', ['sections' => $sections]);
    }

    /** Joins "Latte Single" and "Latte Double" into one dish with two prices, like a printed menu. */
    private function dishes($products): array
    {
        $dishes = [];
        foreach ($products as $product) {
            [$ar, $en, $size] = $this->splitSize($product);
            $key = $en.'|'.$ar;
            $dishes[$key] ??= ['name_ar' => $ar, 'name_en' => $en, 'image' => $product->imageUrl(), 'options' => []];
            $dishes[$key]['options'][] = [
                'id' => $product->id, 'size' => $size, 'price' => $product->price,
                'available' => $product->available() !== 0,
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
