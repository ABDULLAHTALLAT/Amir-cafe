<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\OnlineOrder;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Str;
use Tests\TestCase;

class OnlineOrdersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->withoutMiddleware(ThrottleRequests::class);
    }

    private function user(string $role = 'admin'): User
    {
        $user = User::create(['name' => 'Staff', 'username' => 'staff-'.$role, 'password' => 'secret-pass', 'role' => $role, 'is_active' => true]);
        $this->actingAs($user);

        return $user;
    }

    private function product(string $name): Product
    {
        return Product::where('name_en', $name)->firstOrFail();
    }

    private function payload(array $extra = [], ?Product $product = null, int $quantity = 2): array
    {
        $product ??= $this->product('Latte Double');

        return array_merge([
            'token' => (string) Str::uuid(), 'order_type' => 'dine_in', 'table_number' => '7',
            'items' => [['id' => $product->id, 'quantity' => $quantity, 'note' => 'less sugar']],
        ], $extra);
    }

    private function place(array $extra = [], ?Product $product = null, int $quantity = 2): OnlineOrder
    {
        $data = $this->payload($extra, $product, $quantity);
        $this->postJson('/order', $data)->assertOk();

        return OnlineOrder::where('token', $data['token'])->firstOrFail();
    }

    private function stocks(Product $product): array
    {
        return $product->recipe()->with('ingredient')->get()->map(fn ($r) => $r->ingredient->stock)->all();
    }

    public function test_sending_an_order_saves_it_once_without_selling_anything(): void
    {
        $latte = $this->product('Latte Double');
        $before = $this->stocks($latte);
        $data = $this->payload();

        $first = $this->postJson('/order', $data)->assertOk()->json('tracking_url');
        $this->assertSame($first, $this->postJson('/order', $data)->assertOk()->json('tracking_url'));

        $order = OnlineOrder::firstOrFail();
        $this->assertSame(1, OnlineOrder::count());
        $this->assertSame('/order/'.$order->tracking, $first);
        $this->assertSame([$latte->price * 2, 'pending', '7'], [$order->total, $order->status, $order->table_number]);
        $this->assertSame(0, Invoice::count());
        $this->assertSame($before, $this->stocks($latte));
    }

    public function test_each_kind_of_order_asks_for_what_it_needs(): void
    {
        $this->postJson('/order', $this->payload(['table_number' => null]))->assertJsonValidationErrors('table_number');
        $this->postJson('/order', $this->payload(['order_type' => 'takeaway']))->assertJsonValidationErrors(['customer_name', 'customer_phone']);
        $delivery = ['order_type' => 'delivery', 'customer_name' => 'Mona', 'customer_phone' => '01000000000'];
        $this->postJson('/order', $this->payload($delivery))->assertJsonValidationErrors('address');
        $this->postJson('/order', $this->payload($delivery + ['address' => '5 Nile St']))->assertOk();
        $this->postJson('/order', $this->payload(['items' => []]))->assertJsonValidationErrors('items');
        $this->assertSame(1, OnlineOrder::count());
        $this->assertNull(OnlineOrder::first()->table_number);
    }

    public function test_hidden_and_sold_out_products_cannot_be_ordered(): void
    {
        $latte = $this->product('Latte Double');
        $latte->update(['is_active' => false]);
        $this->postJson('/order', $this->payload([], $latte))->assertJsonValidationErrors('items');

        $water = $this->product('Small Water');
        $water->update(['stock' => 1]);
        $this->postJson('/order', $this->payload([], $water, 2))->assertJsonValidationErrors('items');
        $this->assertSame(0, OnlineOrder::count());
    }

    public function test_accepting_makes_one_invoice_at_the_agreed_price_then_the_customer_follows_each_step(): void
    {
        $latte = $this->product('Latte Double');
        $order = $this->place();
        $agreed = $latte->price;
        $latte->update(['price' => $agreed + 500]); // the menu changed after the order
        Setting::updateOrCreate(['key' => 'tax_rate'], ['value' => '14']);
        $before = $this->stocks($latte);

        $this->user('cashier');
        $this->post("/online-orders/{$order->id}/accept", ['payment_method' => 'cash'])->assertSessionHasNoErrors();
        $this->post("/online-orders/{$order->id}/accept", ['payment_method' => 'cash'])->assertSessionHasErrors('order');

        $invoice = Invoice::firstOrFail();
        $this->assertSame(1, Invoice::count());
        $this->assertSame([$agreed * 2, 'dine_in', '7'], [$invoice->total, $invoice->order_type, $invoice->table_number]);
        $this->assertNotSame($before, $this->stocks($latte));
        $this->assertSame(['preparing', $invoice->id], [$order->refresh()->status, $order->invoice_id]);

        $this->post("/online-orders/{$order->id}/advance", ['from' => 'preparing'])->assertSessionHasNoErrors();
        $this->post("/online-orders/{$order->id}/advance", ['from' => 'preparing'])->assertSessionHasErrors('order');
        $this->assertSame('on_the_way', $order->refresh()->status);
        $this->get('/online-orders')->assertOk();
        $this->post("/online-orders/{$order->id}/advance", ['from' => 'on_the_way'])->assertSessionHasNoErrors();
        $this->assertSame('completed', $order->refresh()->status);
    }

    public function test_takeaway_waits_at_the_counter(): void
    {
        $order = $this->place(['order_type' => 'takeaway', 'customer_name' => 'Ali', 'customer_phone' => '01111111111']);
        $this->assertSame(['pending', 'preparing', 'ready', 'completed'], $order->steps());
    }

    public function test_rejected_and_cancelled_orders_tell_the_customer_why(): void
    {
        $rejected = $this->place();
        $accepted = $this->place();
        $this->user();

        $this->post("/online-orders/{$rejected->id}/reject", ['reason' => 'closing now'])->assertSessionHasNoErrors();
        $this->getJson("/order/{$rejected->tracking}/status")->assertJson(['status' => 'rejected', 'reason' => 'closing now']);

        $this->post("/online-orders/{$accepted->id}/accept", ['payment_method' => 'card']);
        $this->post("/online-orders/{$accepted->id}/reject", ['reason' => 'late'])->assertSessionHasErrors('order');
        $this->post('/invoices/'.$accepted->refresh()->invoice_id.'/void', ['reason' => 'customer left']);
        $this->assertSame('cancelled', $accepted->refresh()->status);
        $this->assertSame(0, OnlineOrder::whereIn('status', OnlineOrder::ACTIVE)->count());
    }

    public function test_the_public_status_has_no_personal_details(): void
    {
        $order = $this->place(['order_type' => 'delivery', 'customer_name' => 'Mona', 'customer_phone' => '01000000000', 'address' => '5 Nile St']);

        $response = $this->getJson("/order/{$order->tracking}/status")->assertOk();
        $this->assertSame(['status', 'label', 'reason'], array_keys($response->json()));
        $this->getJson('/order/'.Str::uuid().'/status')->assertNotFound();
        $this->get("/order/{$order->id}")->assertNotFound();
    }

    public function test_staff_are_told_about_new_orders_and_their_table(): void
    {
        $this->get('/online-orders/feed')->assertRedirect('/login');
        $order = $this->place();
        $this->user('cashier');

        $feed = $this->getJson('/online-orders/feed')->assertOk()->json();
        $this->assertSame([1, $order->id], [$feed['pending'], $feed['latest']['id']]);
        $this->assertStringContainsString('ترابيزة 7', $feed['latest']['text']);
        $this->get('/online-orders')->assertOk()->assertSee($order->number())->assertSee('less sugar');
        $this->get('/pos')->assertOk()->assertSee('js/order-alerts.js', false);
    }

    public function test_ordering_can_be_switched_off(): void
    {
        Setting::updateOrCreate(['key' => 'ordering_enabled'], ['value' => '0']);

        $this->postJson('/order', $this->payload())->assertForbidden();
        $this->get('/menu')->assertOk()->assertDontSee('id="checkout"', false);
    }

    public function test_menu_tracking_and_table_card_pages_open_in_both_languages(): void
    {
        $order = $this->place();
        foreach (['ar', 'en'] as $locale) {
            $this->withSession(['locale' => $locale])->get('/menu')->assertOk()->assertSee('id="checkout"', false)->assertSee('id="detail"', false);
            $this->withSession(['locale' => $locale])->get("/order/{$order->tracking}")->assertOk()->assertSee('noindex')->assertSee($order->number());
        }
        $this->user();
        $this->get('/menu-qr?table=5')->assertOk()->assertSee('data-table="5"', false)->assertSee('table=5', false);
        $this->get('/products/'.$this->product('Latte Double')->id.'/edit')->assertOk()->assertSee('description_ar', false);
    }
}
