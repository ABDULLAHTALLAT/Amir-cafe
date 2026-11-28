<?php

namespace Tests\Feature;

use App\Models\BeanBatch;
use App\Models\Expense;
use App\Models\Ingredient;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\TestCase;

class MenuAndBagsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function owner(): User
    {
        $user = User::create(['name' => 'Owner', 'username' => 'owner', 'password' => 'secret-pass', 'role' => 'admin', 'is_active' => true]);
        $this->actingAs($user);

        return $user;
    }

    private function product(string $name): Product
    {
        return Product::where('name_en', $name)->firstOrFail();
    }

    private function sell(Product $product, int $quantity)
    {
        return $this->postJson('/pos/checkout', [
            'token' => (string) Str::uuid(), 'payment_method' => 'cash',
            'items' => [['id' => $product->id, 'quantity' => $quantity]],
        ]);
    }

    public function test_every_sample_product_has_its_own_picture_file(): void
    {
        foreach (Product::all() as $product) {
            $this->assertNotNull($product->image, $product->name_en);
            $this->assertFileExists(public_path($product->image));
        }
        $this->assertSame(Product::count(), Product::distinct()->count('image'));
    }

    public function test_guests_see_the_menu_with_meta_description_and_without_hidden_products(): void
    {
        $this->product('Cheesecake')->update(['is_active' => false]);

        $this->get('/menu')->assertOk()
            ->assertSee('<meta name="description"', false)
            ->assertSee('property="og:description"', false)
            ->assertSee('AURORA')
            ->assertSee('قهوة تركي سادة')
            ->assertSee('data-add="'.$this->product('Latte Double')->id.'"', false)
            ->assertDontSee('تشيز كيك');

        $this->withSession(['locale' => 'en'])->get('/menu')->assertOk()->assertSee('Turkish Plain');
    }

    public function test_sold_out_items_cannot_be_chosen_on_the_menu(): void
    {
        $water = $this->product('Small Water');
        $water->update(['stock' => 0]);

        $this->get('/menu')->assertOk()->assertDontSee('data-add="'.$water->id.'"', false);
    }

    public function test_menu_qr_page_warns_about_a_local_address_and_saves_a_real_one(): void
    {
        $this->get('/menu-qr')->assertRedirect('/login');
        $this->owner();
        $this->get('/menu-qr')->assertOk()->assertSee('start-network.bat');

        $this->put('/menu-qr', ['menu_url' => 'javascript:alert(1)'])->assertSessionHasErrors('menu_url');
        $this->put('/menu-qr', ['menu_url' => 'http://192.168.1.10:8000/menu'])->assertSessionHasNoErrors();

        $this->get('/menu-qr')->assertOk()->assertSee('data-url="http://192.168.1.10:8000/menu"', false)->assertDontSee('start-network.bat');
    }

    public function test_owner_can_upload_and_replace_a_product_picture(): void
    {
        $this->owner();
        $product = $this->product('Small Water');
        $data = [
            'category_id' => $product->category_id, 'name_ar' => $product->name_ar, 'name_en' => $product->name_en,
            'price' => 10, 'low_stock_at' => 10, 'is_active' => 1, 'track_stock' => 1,
        ];
        // A real 1x1 PNG, so the test does not need the GD extension.
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhWMjWwAAAABJRU5ErkJggg==');

        $this->put("/products/{$product->id}", $data + ['image' => UploadedFile::fake()->createWithContent('a.png', $png)])->assertSessionHasNoErrors();
        $first = $product->fresh()->image;
        $this->assertStringStartsWith('uploads/products/', $first);
        $this->assertFileExists(public_path($first));

        $this->put("/products/{$product->id}", $data + ['image' => UploadedFile::fake()->createWithContent('b.png', $png)])->assertSessionHasNoErrors();
        $second = $product->fresh()->image;
        $this->assertFileDoesNotExist(public_path($first));

        // Saving without a new file keeps the picture.
        $this->put("/products/{$product->id}", $data)->assertSessionHasNoErrors();
        $this->assertSame($second, $product->fresh()->image);

        $this->put("/products/{$product->id}", $data + ['image' => UploadedFile::fake()->createWithContent('x.php', '<?php echo 1;')])->assertSessionHasErrors('image');
        File::delete(public_path($second));
    }

    public function test_a_bean_bag_gives_the_real_cups_and_waste(): void
    {
        $this->owner();
        $bean = Ingredient::where('name_en', 'Turkish blend (plain)')->firstOrFail();
        $single = $this->product('Turkish Plain Single');
        $this->sell($single, 2)->assertOk(); // sold before the bag was opened: not part of it

        $this->post('/bean-bags', ['ingredient_id' => $bean->id, 'weight' => 1])->assertSessionHasNoErrors();
        $this->post('/bean-bags', ['ingredient_id' => $bean->id, 'weight' => 1])->assertSessionHasErrors('weight');
        $batch = BeanBatch::firstOrFail();

        $this->sell($single, 40)->assertOk();                                  // 280 g
        $this->sell($this->product('Turkish Plain Double'), 10)->assertOk();   // 140 g
        $this->sell($single, 5)->assertOk();
        $this->post('/invoices/'.Invoice::latest('id')->value('id').'/void', ['reason' => 'test']);
        $this->post("/ingredients/{$bean->id}/adjust", ['type' => 'waste', 'quantity' => 0.03]);
        $this->get('/bean-bags')->assertOk();
        $before = $bean->fresh()->stock;

        // 1000 g bag with 500 g left: 500 g used, 420 g in cups, 30 g already recorded, 50 g not recorded yet.
        $this->post("/bean-bags/{$batch->id}/close", ['leftover' => 500])->assertSessionHasNoErrors();
        $this->post("/bean-bags/{$batch->id}/close", ['leftover' => 400])->assertSessionHasErrors('leftover');

        $batch->refresh();
        $this->assertSame([50, 420, 30, 50, null], [$batch->cups, $batch->sold_grams, $batch->recorded_loss, $batch->closing_loss, $batch->open_key]);
        $this->assertSame([500, 80, 100.0], [$batch->usedGrams(), $batch->wasteGrams(), $batch->cupsPerKilo()]);
        $this->assertSame($before - 50, $bean->fresh()->stock);

        foreach (['ar', 'en'] as $locale) {
            $this->withSession(['locale' => $locale])->get('/bean-bags')->assertOk();
        }
    }

    public function test_switched_off_shifts_change_nothing(): void
    {
        $this->owner();
        $this->post('/shifts/open', ['opening_cash' => 100]);

        $this->sell($this->product('Small Water'), 1)->assertOk();
        $this->post('/expenses', ['category' => 'supplies', 'amount' => 5, 'spent_at' => today()->toDateString(), 'from_drawer' => 1])->assertSessionHasNoErrors();

        $this->assertNull(Invoice::firstOrFail()->shift_id);
        $this->assertNull(Expense::firstOrFail()->shift_id);
        $this->get('/shifts')->assertOk();
        $this->get('/dashboard')->assertOk()->assertDontSee('🕒 الورديات المفتوحة');
        $this->post('/shifts/close', ['counted_cash' => 100])->assertSessionHasNoErrors();
        $this->get('/shifts')->assertOk();
    }

    public function test_settings_keep_the_meta_description(): void
    {
        $this->owner();
        $this->put('/settings', ['name_ar' => 'أورورا', 'name_en' => 'AURORA', 'tax_rate' => 0, 'meta_description' => 'Best coffee in town'])->assertSessionHasNoErrors();

        $this->assertSame('0', Setting::shop()['shifts_enabled']);
        $this->get('/menu')->assertSee('content="Best coffee in town"', false);
    }
}
