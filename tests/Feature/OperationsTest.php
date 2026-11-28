<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\Ingredient;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Setting;
use App\Models\Shift;
use App\Models\Supplier;
use App\Models\User;
use App\Services\ReportService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class OperationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::create(['name' => 'Owner', 'username' => 'owner', 'password' => 'secret-pass', 'role' => 'admin', 'is_active' => true]));
    }

    private function product(string $name): Product
    {
        return Product::with('recipe.ingredient')->where('name_en', $name)->firstOrFail();
    }

    private function bean(string $name): Ingredient
    {
        return Ingredient::where('name_en', $name)->firstOrFail();
    }

    private function sell(array $items, array $extra = [])
    {
        return $this->postJson('/pos/checkout', array_merge([
            'token' => (string) Str::uuid(), 'payment_method' => 'cash',
            'items' => array_map(fn ($i) => ['id' => $i[0]->id, 'quantity' => $i[1]], $items),
        ], $extra));
    }

    public function test_menu_has_at_least_ninety_products_and_seeding_twice_adds_nothing(): void
    {
        $count = Product::count();
        $this->assertGreaterThanOrEqual(90, $count);
        $this->seed(DatabaseSeeder::class);
        $this->assertSame($count, Product::count());
        $this->assertSame(0, Product::where('track_stock', false)->doesntHave('recipe')->count());
    }

    public function test_single_and_double_take_exact_grams_from_the_right_bean(): void
    {
        $bean = $this->bean('Turkish blend (plain)');
        $this->assertSame(10000, $bean->stock);

        $this->sell([[$this->product('Turkish Plain Single'), 3], [$this->product('Turkish Plain Double'), 2]])->assertOk();

        $this->assertSame(10000 - 3 * 7 - 2 * 14, $bean->fresh()->stock);
        $used = app(ReportService::class)->consumption(today(), today());
        $this->assertSame(49, (int) $used[$bean->id]);
    }

    public function test_shared_ingredients_cannot_be_oversold_and_nothing_changes(): void
    {
        $milk = $this->bean('Milk');
        $milk->update(['stock' => 300]);
        $beans = $this->bean('Espresso beans');

        // Latte uses 200 ml and cappuccino 150 ml: together they need more than 300 ml.
        $this->sell([[$this->product('Latte Single'), 1], [$this->product('Cappuccino Single'), 1]])->assertStatus(422);

        $this->assertSame(300, $milk->fresh()->stock);
        $this->assertSame($beans->stock, $beans->fresh()->stock);
        $this->assertSame(0, Invoice::count());
    }

    public function test_cancel_restores_what_was_really_used_even_if_the_recipe_changed(): void
    {
        $latte = $this->product('Latte Double');
        $beans = $this->bean('Espresso beans');
        $milk = $this->bean('Milk');
        $this->sell([[$latte, 2]])->assertOk();
        $latte->recipe()->update(['quantity' => 1]);

        $this->post('/invoices/'.Invoice::firstOrFail()->id.'/void', ['reason' => 'test'])->assertSessionHasNoErrors();

        $this->assertSame($beans->stock, $beans->fresh()->stock);
        $this->assertSame($milk->stock, $milk->fresh()->stock);
    }

    public function test_recipe_cost_is_saved_on_the_invoice(): void
    {
        $this->sell([[$this->product('Turkish Plain Single'), 1]])->assertOk();
        // 7 g of beans at 480 EGP per kg = 3.36 EGP
        $this->assertSame(336, Invoice::firstOrFail()->items()->first()->cost);
    }

    public function test_purchase_adds_stock_once_and_updates_average_cost(): void
    {
        $bean = $this->bean('Turkish blend (plain)'); // 10 kg at 480
        $water = $this->product('Small Water');
        $supplier = Supplier::create(['name' => 'Roaster']);
        $data = [
            'token' => (string) Str::uuid(), 'supplier_id' => $supplier->id, 'purchased_at' => today()->toDateString(),
            'lines' => [
                ['target' => "ingredient:{$bean->id}", 'quantity' => 10, 'total' => 6000],
                ['target' => "product:{$water->id}", 'quantity' => 24, 'total' => 120],
                ['target' => '', 'quantity' => '', 'total' => ''],
            ],
        ];

        $this->post('/purchases', $data)->assertSessionHasNoErrors();
        $this->post('/purchases', $data);

        $this->assertSame(1, Purchase::count());
        $this->assertSame([20000, 54000], [$bean->fresh()->stock, $bean->fresh()->cost_per_unit]);
        $this->assertSame($water->stock + 24, $water->fresh()->stock);
        $this->assertSame(612000, Purchase::firstOrFail()->total);
    }

    public function test_ingredient_waste_reduces_stock_and_appears_in_profit_report(): void
    {
        $bean = $this->bean('Turkish blend (plain)');
        $this->post("/ingredients/{$bean->id}/adjust", ['type' => 'waste', 'quantity' => 0.5])->assertSessionHasNoErrors();

        $this->assertSame(9500, $bean->fresh()->stock);
        $summary = app(ReportService::class)->summary(today(), today());
        $this->assertSame(24000, $summary['waste']);
        $this->assertSame(-24000, $summary['net']);
    }

    public function test_shift_expected_cash_counts_cash_sales_and_drawer_expenses(): void
    {
        Setting::create(['key' => 'shifts_enabled', 'value' => '1']);
        $this->post('/shifts/open', ['opening_cash' => 200]);
        $this->post('/shifts/open', ['opening_cash' => 50])->assertSessionHasErrors('shift');
        $water = $this->product('Small Water');
        $this->sell([[$water, 3]])->assertOk();
        $this->sell([[$water, 1]], ['payment_method' => 'card'])->assertOk();
        $this->post('/expenses', ['category' => 'supplies', 'amount' => 15, 'spent_at' => today()->toDateString(), 'from_drawer' => 1]);

        $this->post('/shifts/close', ['counted_cash' => 215]);

        $shift = Shift::firstOrFail();
        $this->assertSame([21500, 21500, null], [$shift->expected_cash, $shift->counted_cash, $shift->open_key]);
        $this->delete('/expenses/'.Expense::firstOrFail()->id)->assertSessionHasErrors('expense');
    }

    public function test_ledger_shows_actual_quantities_for_tea_milk_and_beans(): void
    {
        $tea = $this->bean('Tea bag');
        $milk = $this->bean('Milk');
        $beans = $this->bean('Espresso beans');
        $this->sell([[$this->product('Tea with Milk'), 3], [$this->product('Latte Single'), 2]])->assertOk();
        $this->post("/ingredients/{$milk->id}/adjust", ['type' => 'waste', 'quantity' => 0.5]);
        // 60 L - 0.7 L sold - 0.5 L waste = 58.8 L expected, but only 58 L are really there.
        $this->post("/ingredients/{$milk->id}/adjust", ['type' => 'count', 'quantity' => 58]);

        $ledger = app(ReportService::class)->ingredientLedger(today(), today());

        $this->assertSame([3, 997], [$ledger[$tea->id]['sold'], $ledger[$tea->id]['closing']]);
        $this->assertSame(18, $ledger[$beans->id]['sold']);
        $row = $ledger[$milk->id];
        $this->assertSame([0, 60000, 700, 500, -800, 58000], [$row['opening'], $row['added'], $row['sold'], $row['waste'], $row['difference'], $row['closing']]);
        $this->assertSame($milk->fresh()->stock, $row['closing']);

        // On the next day, today's closing balance is the opening balance.
        $next = app(ReportService::class)->ingredientLedger(today()->addDay(), today()->addDay());
        $this->assertSame([58000, 58000, 0], [$next[$milk->id]['opening'], $next[$milk->id]['closing'], $next[$milk->id]['sold']]);

        foreach (['ar', 'en'] as $locale) {
            $this->withSession(['locale' => $locale])->get('/ingredient-ledger')->assertOk();
        }
    }

    public function test_add_product_with_recipe(): void
    {
        $bean = $this->bean('Yemeni beans');
        $this->post('/products', [
            'category_id' => $this->product('Small Water')->category_id, 'name_ar' => 'تجربة', 'name_en' => 'Trial cup', 'icon' => '☕',
            'price' => 90, 'low_stock_at' => 0, 'is_active' => 1, 'track_stock' => 1,
            'recipe' => [['ingredient_id' => $bean->id, 'quantity' => 12], ['ingredient_id' => '', 'quantity' => '']],
        ])->assertSessionHasNoErrors();

        $product = $this->product('Trial cup');
        $this->assertFalse($product->track_stock);
        $this->assertSame(250, $product->available());
    }

    public function test_orders_keep_type_table_notes_and_print_a_preparation_ticket(): void
    {
        $this->postJson('/pos/checkout', [
            'token' => (string) Str::uuid(), 'payment_method' => 'cash', 'order_type' => 'dine_in', 'table_number' => '7',
            'items' => [['id' => $this->product('Tea')->id, 'quantity' => 1, 'note' => 'extra sugar']],
        ])->assertOk();
        $invoice = Invoice::firstOrFail();

        $this->get("/invoices/{$invoice->id}/receipt?ticket=1")->assertOk()->assertSee('extra sugar')->assertSee('7');
    }

    public function test_new_pages_render_with_data_in_both_languages(): void
    {
        $bean = $this->bean('Turkish blend (plain)');
        $this->sell([[$this->product('Turkish Plain Single'), 1]])->assertOk();
        $this->post('/purchases', [
            'token' => (string) Str::uuid(), 'purchased_at' => today()->toDateString(),
            'lines' => [['target' => "ingredient:{$bean->id}", 'quantity' => 1, 'total' => 500]],
        ]);
        $this->post('/suppliers', ['name' => 'Roaster']);
        $this->post('/shifts/open', ['opening_cash' => 0]);
        $this->post('/expenses', ['category' => 'rent', 'amount' => 10, 'spent_at' => today()->toDateString()]);
        $purchase = Purchase::firstOrFail();
        $product = $this->product('Latte Single');

        foreach (['ar', 'en'] as $locale) {
            foreach (['/dashboard', '/pos', '/reports', '/coffee-yield', '/ingredients', '/ingredients?kind=bean', '/ingredients/create',
                "/ingredients/{$bean->id}/edit", '/suppliers', '/purchases', '/purchases/create', "/purchases/{$purchase->id}",
                '/expenses', '/shifts', '/products?category='.$product->category_id, "/products/{$product->id}/edit"] as $url) {
                $this->withSession(['locale' => $locale])->get($url)->assertOk();
            }
        }
    }
}
