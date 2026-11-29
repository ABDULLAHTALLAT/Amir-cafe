<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Product;
use App\Services\StockService;
use Illuminate\Database\Seeder;

/**
 * Sample menu with recipes. Prices and grams per cup are starting examples:
 * the owner should set the real ones from the Products screen.
 */
class MenuSeeder extends Seeder
{
    private array $ids = [];

    public function run(): void
    {
        if (Product::exists()) {
            return;
        }
        foreach (Ingredient::all() as $ingredient) {
            foreach (IngredientSeeder::ITEMS as $key => $item) {
                if ($item[3] === $ingredient->name_en) {
                    $this->ids[$key] = $ingredient->id;
                }
            }
        }

        $this->turkishCoffee();
        $this->espressoDrinks();
        $this->recipes('قهوة أخرى', 'Other Coffee', '☕', [
            ['قهوة فرنساوي', 'French Coffee', 40, ['french' => 15, 'milk' => 120]],
            ['قهوة فرنساوي بالبندق', 'French Hazelnut Coffee', 48, ['french' => 15, 'milk' => 120, 'hazelnut' => 20]],
            ['نسكافيه بلاك', 'Instant Coffee Black', 25, ['nescafe' => 4]],
            ['نسكافيه باللبن', 'Instant Coffee with Milk', 35, ['nescafe' => 4, 'milk' => 120]],
            ['نسكافيه ٣ في ١', 'Instant Coffee 3-in-1', 30, ['nescafe' => 4, 'creamer' => 12]],
        ]);
        $this->recipes('القهوة المثلجة', 'Iced Coffee', '🧊', [
            ['آيس أمريكانو', 'Iced Americano', 50, ['espresso' => 18]],
            ['آيس لاتيه', 'Iced Latte', 65, ['espresso' => 18, 'milk' => 200]],
            ['آيس موكا', 'Iced Mocha', 70, ['espresso' => 18, 'milk' => 180, 'chocosauce' => 30]],
            ['آيس كراميل ماكياتو', 'Iced Caramel Macchiato', 75, ['espresso' => 18, 'milk' => 180, 'caramel' => 25, 'vanilla' => 15]],
            ['آيس سبانش لاتيه', 'Iced Spanish Latte', 75, ['espresso' => 18, 'milk' => 180, 'condensed' => 30]],
            ['فرابيه قهوة', 'Coffee Frappe', 70, ['espresso' => 18, 'milk' => 150, 'icecream' => 60]],
            ['فرابيه كراميل', 'Caramel Frappe', 75, ['espresso' => 18, 'milk' => 150, 'caramel' => 30, 'cream' => 30]],
            ['أفوجاتو', 'Affogato', 65, ['espresso' => 18, 'icecream' => 100]],
        ]);
        $this->recipes('الشاي والأعشاب', 'Tea & Herbs', '🫖', [
            ['شاي', 'Tea', 15, ['teabag' => 1]],
            ['شاي دوبل', 'Double Tea', 20, ['teabag' => 2]],
            ['شاي بالنعناع', 'Mint Tea', 18, ['teabag' => 1, 'mint' => 3]],
            ['شاي بلبن', 'Tea with Milk', 25, ['teabag' => 1, 'milk' => 100]],
            ['شاي أخضر', 'Green Tea', 22, ['greentea' => 1]],
            ['شاي أخضر بالنعناع', 'Green Mint Tea', 25, ['greentea' => 1, 'mint' => 3]],
            ['ينسون', 'Anise', 20, ['anise' => 5]],
            ['ينسون باللبن', 'Anise with Milk', 28, ['anise' => 5, 'milk' => 100]],
            ['نعناع', 'Mint Infusion', 18, ['mint' => 6]],
            ['قرفة', 'Cinnamon', 20, ['cinnamon' => 5]],
            ['قرفة باللبن', 'Cinnamon with Milk', 30, ['cinnamon' => 5, 'milk' => 150]],
            ['كركديه ساخن', 'Hot Hibiscus', 20, ['hibiscus' => 8]],
            ['جنزبيل بالعسل', 'Ginger with Honey', 30, ['ginger' => 6, 'honey' => 15]],
            ['جنزبيل بالليمون', 'Ginger with Lemon', 28, ['ginger' => 6, 'lemon' => 30]],
        ]);
        $this->recipes('مشروبات ساخنة', 'Hot Drinks', '🍫', [
            ['هوت شوكليت', 'Hot Chocolate', 50, ['cocoa' => 25, 'milk' => 200]],
            ['هوت شوكليت بالكريمة', 'Hot Chocolate with Cream', 60, ['cocoa' => 25, 'milk' => 180, 'cream' => 30]],
            ['سحلب', 'Sahlab', 40, ['sahlab' => 30, 'milk' => 200]],
            ['سحلب نوتيلا', 'Nutella Sahlab', 55, ['sahlab' => 30, 'milk' => 200, 'nutella' => 25]],
            ['ماتشا لاتيه', 'Matcha Latte', 70, ['matcha' => 4, 'milk' => 220]],
            ['لبن سادة', 'Hot Milk', 25, ['milk' => 220]],
            ['لبن بالعسل', 'Milk with Honey', 35, ['milk' => 220, 'honey' => 20]],
        ]);
        $this->recipes('العصائر الفريش', 'Fresh Juices', '🍹', [
            ['عصير مانجو', 'Mango Juice', 45, ['mango' => 250]],
            ['عصير برتقال', 'Orange Juice', 40, ['orange' => 500]],
            ['عصير فراولة', 'Strawberry Juice', 40, ['strawberry' => 220]],
            ['عصير جوافة', 'Guava Juice', 35, ['guava' => 220]],
            ['جوافة باللبن', 'Guava with Milk', 40, ['guava' => 200, 'milk' => 120]],
            ['موز باللبن', 'Banana with Milk', 40, ['banana' => 180, 'milk' => 200]],
            ['موز باللبن والبلح', 'Banana Date Milk', 48, ['banana' => 150, 'milk' => 200, 'dates' => 40]],
            ['ليمون', 'Lemonade', 28, ['lemon' => 100]],
            ['ليمون بالنعناع', 'Lemon Mint', 32, ['lemon' => 100, 'mint' => 8]],
            ['عصير بطيخ', 'Watermelon Juice', 35, ['watermelon' => 400]],
            ['عصير خوخ', 'Peach Juice', 40, ['peach' => 220]],
            ['كوكتيل فواكه', 'Fruit Cocktail', 55, ['mango' => 80, 'strawberry' => 70, 'banana' => 60, 'guava' => 70]],
        ]);
        $this->recipes('سموزي وميلك شيك', 'Smoothies & Shakes', '🥤', [
            ['سموزي مانجو', 'Mango Smoothie', 60, ['mango' => 200, 'yogurt' => 80]],
            ['سموزي فراولة', 'Strawberry Smoothie', 60, ['strawberry' => 180, 'yogurt' => 80]],
            ['سموزي خوخ', 'Peach Smoothie', 60, ['peach' => 180, 'yogurt' => 80]],
            ['ميلك شيك فانيليا', 'Vanilla Milkshake', 60, ['icecream' => 150, 'milk' => 120, 'vanilla' => 15]],
            ['ميلك شيك شوكولاتة', 'Chocolate Milkshake', 65, ['icecream' => 150, 'milk' => 120, 'chocosauce' => 30]],
            ['ميلك شيك أوريو', 'Oreo Milkshake', 70, ['icecream' => 150, 'milk' => 120, 'oreo' => 4]],
            ['ميلك شيك لوتس', 'Lotus Milkshake', 75, ['icecream' => 150, 'milk' => 120, 'lotus' => 30]],
            ['ميلك شيك نوتيلا', 'Nutella Milkshake', 75, ['icecream' => 150, 'milk' => 120, 'nutella' => 30]],
            ['موهيتو ليمون', 'Lemon Mojito', 45, ['soda' => 250, 'lemon' => 60, 'mint' => 6]],
            ['موهيتو فراولة', 'Strawberry Mojito', 55, ['soda' => 220, 'strawberry' => 80, 'mint' => 5]],
            ['بلو لاجون', 'Blue Lagoon', 55, ['soda' => 250, 'blue' => 30, 'lemon' => 30]],
        ]);

        // Ready-made items counted by the piece: [name_ar, name_en, price, cost, opening stock]
        $this->pieces('مياه ومشروبات غازية', 'Water & Soft Drinks', '🥤', [
            ['مياه صغيرة', 'Small Water', 10, 5, 200], ['مياه كبيرة', 'Large Water', 15, 8, 100],
            ['بيبسي', 'Pepsi', 20, 13, 96], ['بيبسي دايت', 'Diet Pepsi', 20, 13, 48],
            ['كوكاكولا', 'Coca-Cola', 20, 13, 96], ['سبرايت', 'Sprite', 20, 13, 48],
            ['سفن أب', '7UP', 20, 13, 48], ['فانتا برتقال', 'Fanta Orange', 20, 13, 48],
            ['ميرندا', 'Mirinda', 20, 13, 48], ['شويبس رمان', 'Schweppes Pomegranate', 22, 14, 48],
            ['بيريل', 'Birell', 25, 16, 48], ['ريد بول', 'Red Bull', 70, 52, 24],
        ]);
        $this->pieces('حلويات وسناكس', 'Desserts & Snacks', '🍰', [
            ['تشيز كيك', 'Cheesecake', 75, 40, 12], ['كيكة شوكولاتة', 'Chocolate Cake', 65, 32, 12],
            ['ريد فيلفيت', 'Red Velvet', 70, 36, 10], ['براونيز', 'Brownies', 50, 24, 20],
            ['كوكيز', 'Cookie', 30, 13, 30], ['كرواسون سادة', 'Plain Croissant', 35, 17, 20],
            ['كرواسون شوكولاتة', 'Chocolate Croissant', 45, 22, 20], ['دونتس', 'Donut', 30, 14, 24],
            ['مافن', 'Muffin', 35, 16, 20], ['شيبسي', 'Chips', 15, 10, 60],
            ['بسكويت', 'Biscuits', 10, 6, 60], ['شوكولاتة', 'Chocolate Bar', 25, 17, 48],
        ]);
    }

    /** Every Turkish coffee bean in single (7 g) and double (14 g). */
    private function turkishCoffee(): void
    {
        $rows = [];
        foreach ([
            'turkish' => ['سادة', 'Plain', 25, 40], 'spiced' => ['محوج', 'Spiced', 28, 45], 'brazil' => ['برازيلي', 'Brazilian', 30, 48],
            'colombia' => ['كولومبي', 'Colombian', 35, 55], 'yemen' => ['يمني', 'Yemeni', 45, 70],
        ] as $bean => [$ar, $en, $single, $double]) {
            $rows[] = ["قهوة تركي {$ar} سنجل", "Turkish {$en} Single", $single, [$bean => 7]];
            $rows[] = ["قهوة تركي {$ar} دبل", "Turkish {$en} Double", $double, [$bean => 14]];
        }
        $this->recipes('القهوة التركي', 'Turkish Coffee', '☕', $rows);
    }

    /** Espresso drinks: single uses 9 g and double 18 g. */
    private function espressoDrinks(): void
    {
        $rows = [];
        foreach ([
            ['إسبريسو', 'Espresso', 30, []],
            ['ريستريتو', 'Ristretto', 30, []],
            ['أمريكانو', 'Americano', 40, []],
            ['ماكياتو', 'Macchiato', 40, ['milk' => 20]],
            ['كورتادو', 'Cortado', 45, ['milk' => 60]],
            ['كابتشينو', 'Cappuccino', 55, ['milk' => 150]],
            ['لاتيه', 'Latte', 60, ['milk' => 200]],
            ['فلات وايت', 'Flat White', 60, ['milk' => 130]],
            ['موكا', 'Mocha', 65, ['milk' => 170, 'chocosauce' => 25]],
            ['كراميل ماكياتو', 'Caramel Macchiato', 70, ['milk' => 180, 'caramel' => 25]],
            ['سبانش لاتيه', 'Spanish Latte', 70, ['milk' => 180, 'condensed' => 30]],
        ] as [$ar, $en, $price, $extra]) {
            $rows[] = ["{$ar} سنجل", "{$en} Single", $price, ['espresso' => 9] + $extra];
            $rows[] = ["{$ar} دبل", "{$en} Double", $price + 15, ['espresso' => 18] + $extra];
        }
        $this->recipes('الإسبريسو', 'Espresso Bar', '☕', $rows);
    }

    private function recipes(string $ar, string $en, string $icon, array $rows): void
    {
        $category = Category::create(['name_ar' => $ar, 'name_en' => $en]);
        foreach ($rows as [$nameAr, $nameEn, $price, $recipe]) {
            $product = $category->products()->create([
                'name_ar' => $nameAr, 'name_en' => $nameEn, 'icon' => $icon, 'price' => $price * 100,
                'cost' => 0, 'track_stock' => false, 'stock' => 0, 'low_stock_at' => 0, 'image' => Product::sampleImage($nameEn),
            ] + Product::sampleDescription($nameEn));
            foreach ($recipe as $key => $quantity) {
                $product->recipe()->create(['ingredient_id' => $this->ids[$key], 'quantity' => $quantity]);
            }
        }
    }

    private function pieces(string $ar, string $en, string $icon, array $rows): void
    {
        $category = Category::create(['name_ar' => $ar, 'name_en' => $en]);
        $stock = app(StockService::class);
        foreach ($rows as [$nameAr, $nameEn, $price, $cost, $quantity]) {
            $product = $category->products()->create([
                'name_ar' => $nameAr, 'name_en' => $nameEn, 'icon' => $icon, 'price' => $price * 100,
                'cost' => $cost * 100, 'track_stock' => true, 'stock' => 0, 'low_stock_at' => 10, 'image' => Product::sampleImage($nameEn),
            ] + Product::sampleDescription($nameEn));
            $stock->move($product, $quantity, 'opening', null);
        }
    }
}
