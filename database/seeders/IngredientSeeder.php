<?php

namespace Database\Seeders;

use App\Models\Ingredient;
use App\Services\IngredientStockService;
use Illuminate\Database\Seeder;

/** Sample raw materials. Quantities and costs are placeholders to edit from the system. */
class IngredientSeeder extends Seeder
{
    // key => [kind, unit, name_ar, name_en, opening (kg/L/pcs), alert at, cost per kg/L/piece in EGP]
    public const ITEMS = [
        'turkish' => ['bean', 'g', 'بن تركي سادة', 'Turkish blend (plain)', 10, 2, 480],
        'spiced' => ['bean', 'g', 'بن تركي محوج', 'Turkish blend (spiced)', 8, 2, 540],
        'brazil' => ['bean', 'g', 'بن برازيلي', 'Brazilian beans', 6, 1, 520],
        'colombia' => ['bean', 'g', 'بن كولومبي', 'Colombian beans', 5, 1, 680],
        'yemen' => ['bean', 'g', 'بن يمني', 'Yemeni beans', 3, 1, 950],
        'espresso' => ['bean', 'g', 'بن إسبريسو', 'Espresso beans', 10, 2, 700],
        'french' => ['powder', 'g', 'قهوة فرنساوي', 'French coffee powder', 3, 1, 450],
        'nescafe' => ['powder', 'g', 'نسكافيه', 'Instant coffee', 3, 1, 800],
        'creamer' => ['powder', 'g', 'مبيض قهوة', 'Coffee creamer', 3, 1, 220],
        'cocoa' => ['powder', 'g', 'بودرة شوكولاتة', 'Chocolate powder', 4, 1, 260],
        'sahlab' => ['powder', 'g', 'بودرة سحلب', 'Sahlab powder', 3, 1, 200],
        'matcha' => ['powder', 'g', 'ماتشا', 'Matcha', 1, 1, 1500],
        'milk' => ['dairy', 'ml', 'لبن', 'Milk', 60, 10, 38],
        'condensed' => ['dairy', 'ml', 'لبن مكثف', 'Condensed milk', 8, 2, 140],
        'cream' => ['dairy', 'ml', 'كريمة خفق', 'Whipping cream', 6, 1, 160],
        'icecream' => ['dairy', 'g', 'آيس كريم', 'Ice cream', 10, 2, 130],
        'yogurt' => ['dairy', 'g', 'زبادي', 'Yogurt', 8, 2, 60],
        'caramel' => ['syrup', 'ml', 'صوص كراميل', 'Caramel sauce', 4, 1, 180],
        'chocosauce' => ['syrup', 'ml', 'صوص شوكولاتة', 'Chocolate sauce', 4, 1, 180],
        'vanilla' => ['syrup', 'ml', 'سيرب فانيليا', 'Vanilla syrup', 3, 1, 200],
        'hazelnut' => ['syrup', 'ml', 'سيرب بندق', 'Hazelnut syrup', 3, 1, 200],
        'blue' => ['syrup', 'ml', 'سيرب بلو كوراساو', 'Blue curacao syrup', 2, 1, 200],
        'teabag' => ['tea', 'pc', 'فتلة شاي', 'Tea bag', 1000, 100, 1.5],
        'greentea' => ['tea', 'pc', 'فتلة شاي أخضر', 'Green tea bag', 300, 50, 2.5],
        'anise' => ['tea', 'g', 'ينسون', 'Anise', 2, 1, 220],
        'cinnamon' => ['tea', 'g', 'قرفة', 'Cinnamon', 2, 1, 300],
        'hibiscus' => ['tea', 'g', 'كركديه', 'Hibiscus', 3, 1, 160],
        'mint' => ['tea', 'g', 'نعناع', 'Mint', 1, 1, 80],
        'ginger' => ['tea', 'g', 'جنزبيل', 'Ginger', 2, 1, 140],
        'mango' => ['fruit', 'g', 'مانجو', 'Mango', 25, 5, 60],
        'orange' => ['fruit', 'g', 'برتقال', 'Orange', 30, 5, 20],
        'strawberry' => ['fruit', 'g', 'فراولة', 'Strawberry', 15, 3, 50],
        'guava' => ['fruit', 'g', 'جوافة', 'Guava', 15, 3, 30],
        'banana' => ['fruit', 'g', 'موز', 'Banana', 15, 3, 30],
        'lemon' => ['fruit', 'g', 'ليمون', 'Lemon', 10, 2, 35],
        'watermelon' => ['fruit', 'g', 'بطيخ', 'Watermelon', 20, 4, 15],
        'peach' => ['fruit', 'g', 'خوخ', 'Peach', 10, 2, 55],
        'dates' => ['fruit', 'g', 'بلح', 'Dates', 5, 1, 90],
        'honey' => ['other', 'g', 'عسل', 'Honey', 3, 1, 250],
        'soda' => ['other', 'ml', 'مياه غازية', 'Sparkling water', 30, 5, 18],
        'oreo' => ['other', 'pc', 'بسكويت أوريو', 'Oreo biscuit', 200, 30, 2.5],
        'lotus' => ['other', 'g', 'زبدة لوتس', 'Lotus spread', 3, 1, 380],
        'nutella' => ['other', 'g', 'نوتيلا', 'Nutella', 3, 1, 360],
    ];

    public function run(): void
    {
        if (Ingredient::exists()) {
            return;
        }
        $stock = app(IngredientStockService::class);
        foreach (self::ITEMS as [$kind, $unit, $ar, $en, $opening, $alert, $cost]) {
            $factor = Ingredient::factorFor($unit);
            $ingredient = Ingredient::create([
                'kind' => $kind, 'unit' => $unit, 'name_ar' => $ar, 'name_en' => $en, 'stock' => 0,
                'low_stock_at' => $alert * $factor, 'cost_per_unit' => (int) round($cost * 100),
            ]);
            $stock->move($ingredient, $opening * $factor, 'opening', null);
        }
    }
}
