<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\OnlineOrder;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class OnlineOrdersTest extends TestCase
{
    use RefreshDatabase;

    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->customer = $this->signIn('01000000000');
    }

    // setUser leaves the default (staff) guard alone, so staff routes behave as they do in production.
    private function signIn(string $phone): Customer
    {
        $customer = Customer::create(['name' => 'Mona', 'phone' => $phone, 'password' => 'secret-pass']);
        Auth::guard('customer')->setUser($customer);

        return $customer;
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
        $delivery = ['order_type' => 'delivery'];
        $this->postJson('/order', $this->payload($delivery))->assertJsonValidationErrors('address');
        $this->postJson('/order', $this->payload($delivery + ['address' => '5 Nile St']))->assertOk();
        $this->postJson('/order', $this->payload(['lat' => 30.1]))->assertJsonValidationErrors('lng');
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
        $order = $this->place(['order_type' => 'takeaway']);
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

    public function test_the_name_and_phone_come_from_the_account(): void
    {
        $order = $this->place(['customer_name' => 'Someone else', 'customer_phone' => '01999999999']);

        $this->assertSame([$this->customer->id, 'Mona', '01000000000'], [$order->customer_id, $order->customer_name, $order->customer_phone]);
    }

    public function test_ordering_needs_an_account(): void
    {
        Auth::guard('customer')->logout();

        $this->postJson('/order', $this->payload())->assertUnauthorized()->assertJson(['login_url' => '/account?next=cart']);
        $this->assertSame(0, OnlineOrder::count());
        $this->get('/menu')->assertOk()->assertSee('/account?next=cart', false)->assertDontSee('id="send"', false);
    }

    public function test_only_the_customer_who_ordered_can_follow_it(): void
    {
        $order = $this->place();
        $this->getJson("/order/{$order->tracking}/status")->assertOk();

        $this->signIn('01222222222');
        $this->getJson("/order/{$order->tracking}/status")->assertNotFound();
        $this->get("/order/{$order->tracking}")->assertNotFound();

        Auth::guard('customer')->logout();
        $this->getJson("/order/{$order->tracking}/status")->assertNotFound();
        $this->get("/order/{$order->tracking}")->assertRedirect('/account');
    }

    public function test_one_customer_cannot_flood_the_staff(): void
    {
        for ($i = 0; $i < 3; $i++) {
            $this->place();
        }
        $this->postJson('/order', $this->payload())->assertJsonValidationErrors('items');
    }

    public function test_customers_sign_up_and_sign_in_with_any_spelling_of_their_number(): void
    {
        Auth::guard('customer')->logout();

        $this->post('/account/register', ['name' => 'Ali', 'phone' => '+20 111 222 3333', 'password' => 'secret-pass', 'next' => 'cart'])
            ->assertRedirect(route('menu', ['cart' => 1]));
        $this->assertAuthenticated('customer');
        $this->assertSame('01112223333', Customer::where('name', 'Ali')->value('phone'));
        $this->get('/account')->assertOk()->assertSee('01112223333');
        // A customer account opens no staff screen.
        $this->get('/online-orders')->assertRedirect('/login');
        $this->get('/customers')->assertRedirect('/login');

        $this->post('/account/logout');
        $this->assertGuest('customer');
        $this->post('/account/register', ['name' => 'Ali', 'phone' => '01112223333', 'password' => 'secret-pass'])->assertSessionHasErrors('phone');
        $this->post('/account/login', ['phone' => '01112223333', 'password' => 'wrong-pass'])->assertSessionHasErrors('phone');
        $this->post('/account/login', ['phone' => '٠١١١٢٢٢٣٣٣٣', 'password' => 'secret-pass'])->assertRedirect(route('account'));
        $this->assertAuthenticated('customer');
    }

    public function test_the_owner_sees_customers_and_can_reset_a_password(): void
    {
        $this->place();
        $this->user('cashier');
        $this->get('/customers')->assertForbidden();

        $this->user();
        $this->get('/customers')->assertOk()->assertSee('Mona')->assertSee('01000000000');
        $this->get('/customers?q=nobody')->assertOk()->assertDontSee('01000000000');
        $this->put("/customers/{$this->customer->id}/password", ['password' => 'brand-new-pass'])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('brand-new-pass', $this->customer->fresh()->password));
    }

    public function test_the_progress_follows_the_time_the_staff_estimated(): void
    {
        $order = $this->place();
        $this->getJson("/order/{$order->tracking}/status")->assertJson(['timing' => null, 'eta' => null, 'driver' => null]);
        $this->user();
        $this->freezeSecond();
        $this->post("/online-orders/{$order->id}/accept", ['payment_method' => 'cash', 'prep_minutes' => 10])->assertSessionHasNoErrors();

        $this->travel(4)->minutes();
        $this->getJson("/order/{$order->tracking}/status")->assertJson(['timing' => ['elapsed' => 240, 'total' => 600], 'eta' => 6]);
        $this->travel(20)->minutes();
        // Time alone never moves the order: only the staff do.
        $this->getJson("/order/{$order->tracking}/status")->assertJson(['status' => 'preparing', 'eta' => 0]);
    }

    public function test_the_delivery_person_shares_a_position_only_while_on_the_way(): void
    {
        $order = $this->place(['order_type' => 'delivery', 'address' => '5 Nile St', 'lat' => 30.05, 'lng' => 31.24]);
        $this->assertSame([30.05, '5 Nile St'], [$this->customer->fresh()->lat, $this->customer->fresh()->address]);
        $this->user();
        $this->post("/online-orders/{$order->id}/accept", ['payment_method' => 'cash']);
        $this->post("/online-orders/{$order->id}/advance", ['from' => 'preparing'])->assertSessionHasErrors('order');
        $this->post("/online-orders/{$order->id}/advance", [
            'from' => 'preparing', 'driver_name' => 'Hassan', 'driver_phone' => '010 5555 5555', 'delivery_minutes' => 30,
        ])->assertSessionHasNoErrors();

        $order->refresh();
        $this->assertSame(['on_the_way', '01055555555'], [$order->status, $order->driver_phone]);
        $this->get('/online-orders')->assertOk()->assertSee('/driver/'.$order->driver_token)->assertSee('Hassan');
        $this->get("/order/{$order->tracking}")->assertOk()->assertSee('id="rider"', false);
        $this->get("/driver/{$order->driver_token}")->assertOk()->assertSee('5 Nile St')->assertSee('01000000000');
        $this->get('/driver/'.Str::uuid())->assertNotFound();

        $updated = $order->updated_at;
        $this->travel(1)->minutes();
        $this->postJson("/driver/{$order->driver_token}/location", ['lat' => 95, 'lng' => 31])->assertJsonValidationErrors('lat');
        $this->postJson("/driver/{$order->driver_token}/location", ['lat' => 30.04, 'lng' => 31.23])->assertOk();
        // Moving does not reload the staff screens.
        $this->assertEquals($updated, $order->refresh()->updated_at);
        $this->getJson("/order/{$order->tracking}/status")->assertJson(['driver' => ['name' => 'Hassan', 'phone' => '01055555555', 'lat' => 30.04, 'lng' => 31.23]]);

        $this->post("/driver/{$order->driver_token}/delivered")->assertRedirect("/driver/{$order->driver_token}");
        $order->refresh();
        $this->assertSame(['completed', null, null], [$order->status, $order->driver_lat, $order->driver_seen_at]);
        $this->postJson("/driver/{$order->driver_token}/location", ['lat' => 30.04, 'lng' => 31.23])->assertStatus(410);
        $this->get("/driver/{$order->driver_token}")->assertOk()->assertDontSee('5 Nile St')->assertDontSee('01000000000');
        $this->getJson("/order/{$order->tracking}/status")->assertJson(['status' => 'completed', 'driver' => null]);
    }

    public function test_the_owner_saves_the_cafe_location_and_usual_times(): void
    {
        $this->user();
        $this->get('/settings')->assertOk()->assertSee('id="shop-map"', false);
        $this->put('/settings', ['name_ar' => 'أورورا', 'name_en' => 'AURORA', 'tax_rate' => 0, 'prep_minutes' => 12, 'delivery_minutes' => 40, 'shop_lat' => '30.0500000', 'shop_lng' => '31.2400000'])
            ->assertSessionHasNoErrors();
        $this->assertSame(['12', '40', '30.0500000'], [Setting::shop()['prep_minutes'], Setting::shop()['delivery_minutes'], Setting::shop()['shop_lat']]);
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
