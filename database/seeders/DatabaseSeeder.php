<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Services\StockService;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Sample menu. Prices, costs and quantities are placeholders to edit from the system. */
    public function run(): void
    {
        if (Product::exists()) {
            return;
        }

        // [name_ar, name_en, icon, price, cost, opening stock]
        $menu = [
            ['القهوة', 'Coffee', [
                ['قهوة تركي', 'Turkish Coffee', '☕', 25, 9, 100], ['قهوة دوبل', 'Double Turkish Coffee', '☕', 35, 15, 100],
                ['قهوة فرنساوي', 'French Coffee', '☕', 35, 14, 80], ['إسبريسو', 'Espresso', '☕', 30, 12, 100],
                ['كابتشينو', 'Cappuccino', '☕', 45, 18, 80], ['لاتيه', 'Latte', '🥛', 50, 20, 80],
                ['نسكافيه', 'Nescafe', '☕', 30, 11, 100],
            ]],
            ['المشروبات الساخنة', 'Hot Drinks', [
                ['شاي', 'Tea', '🫖', 15, 4, 200], ['شاي بالنعناع', 'Mint Tea', '🍃', 18, 5, 150],
                ['ينسون', 'Anise', '🌿', 18, 5, 100], ['قرفة', 'Cinnamon', '🪵', 20, 7, 80],
                ['كركديه ساخن', 'Hot Hibiscus', '🌺', 20, 6, 80], ['هوت شوكليت', 'Hot Chocolate', '🍫', 45, 18, 60],
            ]],
            ['المشروبات الباردة', 'Cold Drinks', [
                ['مياه', 'Water', '💧', 10, 5, 120], ['بيبسي', 'Pepsi', '🥤', 20, 13, 60],
                ['كوكاكولا', 'Coca-Cola', '🥤', 20, 13, 60], ['آيس كوفي', 'Iced Coffee', '🧊', 50, 20, 50],
            ]],
            ['العصائر', 'Juices', [
                ['عصير مانجو', 'Mango Juice', '🥭', 40, 20, 40], ['عصير برتقال', 'Orange Juice', '🍊', 35, 16, 40],
                ['ليمون بالنعناع', 'Lemon Mint', '🍋', 30, 11, 40], ['عصير فراولة', 'Strawberry Juice', '🍓', 40, 19, 40],
            ]],
        ];

        $stock = app(StockService::class);
        foreach ($menu as [$ar, $en, $items]) {
            $category = Category::create(['name_ar' => $ar, 'name_en' => $en]);
            foreach ($items as [$nameAr, $nameEn, $icon, $price, $cost, $qty]) {
                $product = $category->products()->create([
                    'name_ar' => $nameAr, 'name_en' => $nameEn, 'icon' => $icon,
                    'price' => $price * 100, 'cost' => $cost * 100, 'track_stock' => true, 'stock' => 0, 'low_stock_at' => 10,
                ]);
                $stock->move($product, $qty, 'opening', null);
            }
        }
    }
}
