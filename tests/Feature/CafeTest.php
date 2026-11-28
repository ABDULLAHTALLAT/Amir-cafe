<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class CafeTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role = 'admin', string $username = 'owner'): User
    {
        return User::create(['name' => $username, 'username' => $username, 'password' => 'secret-pass', 'role' => $role, 'is_active' => true]);
    }

    private function piece(): Product
    {
        return Product::where('track_stock', true)->orderBy('id')->firstOrFail();
    }

    private function order(Product $p, int $qty, array $extra = []): array
    {
        return array_merge(['token' => (string) Str::uuid(), 'payment_method' => 'cash', 'items' => [['id' => $p->id, 'quantity' => $qty]]], $extra);
    }

    public function test_first_run_creates_the_owner(): void
    {
        $this->get('/login')->assertRedirect('/setup');
        $this->get('/setup')->assertOk();
        $this->post('/setup', ['name' => 'Amir', 'username' => 'amir', 'password' => 'secret-pass', 'password_confirmation' => 'secret-pass'])
            ->assertRedirect('/dashboard');
        $this->assertTrue(User::first()->isAdmin());
    }

    public function test_every_page_renders_in_both_languages(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs($this->user());
        $product = $this->piece();
        $this->postJson('/pos/checkout', $this->order($product, 2, ['customer_name' => 'Ali']))->assertOk();
        $invoice = Invoice::first();

        foreach (['ar', 'en'] as $locale) {
            foreach (['/dashboard', '/pos', '/invoices', "/invoices/{$invoice->id}", "/invoices/{$invoice->id}/receipt?print=1",
                '/products', '/products/create', "/products/{$product->id}/edit", '/inventory', '/users', '/settings'] as $url) {
                $this->withSession(['locale' => $locale])->get($url)->assertOk();
            }
        }
        $this->get('/reports/export')->assertOk();
    }

    public function test_sale_uses_server_prices_reduces_stock_and_is_idempotent(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs($this->user());
        $product = $this->piece();
        $order = $this->order($product, 3, ['discount' => 5, 'paid' => 100]);

        $this->postJson('/pos/checkout', $order)->assertOk();
        $this->postJson('/pos/checkout', $order)->assertOk();

        $this->assertSame(1, Invoice::count());
        $this->assertSame($product->stock - 3, $product->fresh()->stock);
        $invoice = Invoice::first();
        $this->assertSame($product->price * 3 - 500, $invoice->total);
        $this->assertSame(10000 - $invoice->total, $invoice->change_due);
        $this->assertSame('INV-'.str_pad((string) $invoice->id, 6, '0', STR_PAD_LEFT), $invoice->number);
    }

    public function test_cannot_oversell_and_nothing_is_saved(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs($this->user());
        [$first, $second] = Product::where('track_stock', true)->orderBy('id')->take(2)->get()->all();
        $order = $this->order($first, 1);
        $order['items'][] = ['id' => $second->id, 'quantity' => $second->stock + 1];

        $this->postJson('/pos/checkout', $order)->assertStatus(422);

        $this->assertSame(0, Invoice::count());
        $this->assertSame($first->stock, $first->fresh()->stock);
    }

    public function test_underpayment_is_rejected(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs($this->user());
        $this->postJson('/pos/checkout', $this->order($this->piece(), 2, ['paid' => 1]))->assertStatus(422);
        $this->assertSame(0, Invoice::count());
    }

    public function test_void_restores_stock_only_once(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs($this->user());
        $product = $this->piece();
        $this->postJson('/pos/checkout', $this->order($product, 4))->assertOk();
        $invoice = Invoice::first();

        $this->post("/invoices/{$invoice->id}/void", ['reason' => 'mistake']);
        $this->post("/invoices/{$invoice->id}/void", ['reason' => 'again']);

        $this->assertSame($product->stock, $product->fresh()->stock);
        $this->assertSame('void', $invoice->fresh()->status);
    }

    public function test_stock_adjustments(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs($this->user());
        $product = $this->piece();

        $this->post("/inventory/{$product->id}", ['type' => 'purchase', 'quantity' => 10]);
        $this->assertSame($product->stock + 10, $product->fresh()->stock);
        $this->post("/inventory/{$product->id}", ['type' => 'count', 'quantity' => 7]);
        $this->assertSame(7, $product->fresh()->stock);
        $this->post("/inventory/{$product->id}", ['type' => 'waste', 'quantity' => 8])->assertSessionHasErrors('stock');
        $this->assertSame(7, $product->fresh()->stock);
    }

    public function test_add_and_update_product(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs($this->user());
        $data = ['category_id' => Category::value('id'), 'name_ar' => 'منتج تجربة', 'name_en' => 'Test item', 'icon' => '🥛', 'price' => 30.5, 'cost' => 10,
            'low_stock_at' => 5, 'opening_stock' => 20, 'track_stock' => 1, 'is_active' => 1];

        $this->post('/products', $data)->assertRedirect('/products');
        $product = Product::where('name_en', 'Test item')->firstOrFail();
        $this->assertSame([3050, 20], [$product->price, $product->stock]);

        $this->put("/products/{$product->id}", array_merge($data, ['price' => 35]))->assertRedirect('/products');
        $this->assertSame([3500, 20], [$product->fresh()->price, $product->fresh()->stock]);
    }

    public function test_cashier_permissions(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs($this->user());
        $this->postJson('/pos/checkout', $this->order(Product::first(), 1))->assertOk();
        $invoice = Invoice::first();

        $this->actingAs($this->user('cashier', 'sara'));
        $this->get('/pos')->assertOk();
        $this->get('/shifts')->assertOk();
        foreach (['/dashboard', '/products', '/inventory', '/users', '/settings', '/reports/export', '/reports', '/coffee-yield', '/ingredient-ledger', '/bean-bags', '/menu-qr', '/ingredients', '/suppliers', '/purchases', '/expenses'] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->get("/invoices/{$invoice->id}")->assertForbidden();
        $this->post("/invoices/{$invoice->id}/void", ['reason' => 'x'])->assertForbidden();
    }
}
