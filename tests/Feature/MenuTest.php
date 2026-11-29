<?php

namespace Tests\Feature;

use App\Models\BeanBatch;
use App\Models\Expense;
use App\Models\Ingredient;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\TestCase;

class MenuTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function owner(): User
    {
        return User::create(['name' => 'Owner', 'username' => 'owner', 'password' => 'secret-pass', 'role' => 'admin', 'is_active' => true]);
    }

    private function product(string $name): Product
    {
        return Product::where('name_en', $name)->firstOrFail();
    }

    private function sell(Product $product, int $quantity): void
    {
        $this->postJson('/pos/checkout', [
            'token' => (string) Str::uuid(), 'payment_method' => 'cash', 'items' => [['id' => $product->id, 'quantity' => $quantity]],
        ])->assertOk();
    }

    public function test_every_sample_product_has_its_own_picture(): void
    {
        foreach (Product::all() as $product) {
            $this->assertNotNull($product->image, $product->name_en);
            $this->assertFileExists(public_path($product->image));
        }
        $this->assertSame(Product::count(), Product::distinct()->count('image'));
    }

    public function test_menu_is_public_grouped_and_hides_private_data(): void
    {
        $this->product('Pepsi')->update(['is_active' => false]);
        $this->product('Coca-Cola')->update(['stock' => 0]);

        foreach (['ar' => 'سلة الطلبات', 'en' => 'Your cart'] as $locale => $text) {
            $this->withSession(['locale' => $locale])->get('/menu')->assertOk()->assertSee($text)
                ->assertSee('name="description"', false)->assertSee('property="og:image"', false)
                ->assertDontSee('noindex')->assertDontSee('data-name="Pepsi"', false)->assertDontSee('data-name="بيبسي"', false);
        }
        $html = $this->withSession(['locale' => 'en'])->get('/menu')->getContent();
        // Single and double share one card.
        $this->assertSame(1, substr_count($html, '<h3>Latte</h3>'));
        $this->assertStringContainsString('data-add="'.$this->product('Latte Double')->id.'"', $html);
        $this->assertStringContainsString('Not available now', $html);
        $this->assertStringNotContainsString('data-add="'.$this->product('Coca-Cola')->id.'"', $html);

        // The data used by the cart leaves out hidden products as well.
        preg_match('~<script type="application/json" id="menu-data">(.*?)</script>~s', $html, $match);
        $items = json_decode($match[1], true)['items'];
        $this->assertArrayNotHasKey($this->product('Pepsi')->id, $items);
        $this->assertFalse($items[$this->product('Coca-Cola')->id]['available']);
    }

    public function test_menu_qr_page_warns_about_local_addresses(): void
    {
        $this->get('/menu-qr')->assertRedirect('/login');
        $this->actingAs($this->owner());
        $warning = 'start-network.bat';

        $this->withSession(['locale' => 'en'])->get('/menu-qr')->assertOk();
        $this->put('/menu-qr', ['menu_url' => 'javascript:alert(1)'])->assertSessionHasErrors('menu_url');
        $this->put('/menu-qr', ['menu_url' => 'http://127.0.0.1:8000/menu']);
        $this->get('/menu-qr')->assertSee($warning);
        $this->put('/menu-qr', ['menu_url' => 'http://192.168.1.10:8000/menu']);
        $this->get('/menu-qr')->assertDontSee($warning)->assertSee('http://192.168.1.10:8000/menu');
    }

    public function test_product_picture_upload_replaces_only_uploaded_files(): void
    {
        $this->actingAs($this->owner());
        $product = $this->product('Small Water');
        $sample = $product->image;
        $data = [
            'category_id' => $product->category_id, 'name_ar' => $product->name_ar, 'name_en' => $product->name_en,
            'price' => 10, 'low_stock_at' => 5, 'track_stock' => 1, 'is_active' => 1,
        ];
        // A real 1x1 PNG, so the test does not need the GD extension.
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhWMjWwAAAABJRU5ErkJggg==');

        $this->put("/products/{$product->id}", $data + ['image' => UploadedFile::fake()->createWithContent('a.png', $png)])->assertSessionHasNoErrors();
        $first = $product->fresh()->image;
        $this->assertStringStartsWith('uploads/products/', $first);
        $this->assertFileExists(public_path($first));
        $this->assertFileExists(public_path($sample));

        $this->put("/products/{$product->id}", $data + ['image' => UploadedFile::fake()->createWithContent('b.png', $png)])->assertSessionHasNoErrors();
        $this->assertFileDoesNotExist(public_path($first));
        File::delete(public_path($product->fresh()->image));

        $this->put("/products/{$product->id}", $data + ['image' => UploadedFile::fake()->createWithContent('x.php', '<?php echo 1;')])->assertSessionHasErrors('image');
    }

    public function test_bean_bag_reports_real_cups_and_waste_once(): void
    {
        $this->actingAs($this->owner());
        $bean = Ingredient::where('name_en', 'Turkish blend (plain)')->firstOrFail(); // 10 kg
        $this->sell($this->product('Turkish Plain Single'), 5); // before the bag: not counted

        $this->post('/bean-bags', ['ingredient_id' => $bean->id, 'weight' => 1])->assertSessionHasNoErrors();
        $this->post('/bean-bags', ['ingredient_id' => $bean->id, 'weight' => 1])->assertSessionHasErrors('weight');
        $this->sell($this->product('Turkish Plain Single'), 40); // 280 g
        $this->sell($this->product('Turkish Plain Double'), 10); // 140 g
        $this->sell($this->product('Turkish Plain Double'), 2);  // cancelled below
        $this->post('/invoices/'.Invoice::latest('id')->firstOrFail()->id.'/void', ['reason' => 'mistake']);
        $this->post("/ingredients/{$bean->id}/adjust", ['type' => 'waste', 'quantity' => 0.03]); // 30 g by hand
        $before = $bean->fresh()->stock;

        $batch = BeanBatch::firstOrFail();
        $this->get('/bean-bags')->assertOk();
        // 1000 g bag with 500 g left: 500 used = 420 sold + 30 recorded + 50 not recorded yet.
        $this->post("/bean-bags/{$batch->id}/close", ['leftover' => 500])->assertSessionHasNoErrors();
        $this->post("/bean-bags/{$batch->id}/close", ['leftover' => 500])->assertSessionHasErrors('leftover');

        $batch->refresh();
        $this->assertSame([50, 420, 30, 50], [$batch->cups, $batch->sold_grams, $batch->recorded_loss, $batch->closing_loss]);
        $this->assertSame(80, $batch->wasteGrams());
        $this->assertSame(100.0, $batch->cupsPerKilo());
        $this->assertSame($before - 50, $bean->fresh()->stock);
        foreach (['ar', 'en'] as $locale) {
            $this->withSession(['locale' => $locale])->get('/bean-bags')->assertOk();
        }
    }

    public function test_shifts_change_nothing_while_switched_off(): void
    {
        $this->actingAs($this->owner());
        $this->post('/shifts/open', ['opening_cash' => 100]);
        $this->sell($this->product('Small Water'), 2);
        $this->post('/expenses', ['category' => 'supplies', 'amount' => 5, 'spent_at' => today()->toDateString(), 'from_drawer' => 1])->assertSessionHasNoErrors();

        $this->assertNull(Invoice::firstOrFail()->shift_id);
        $this->assertNull(Expense::firstOrFail()->shift_id);
        foreach (['/pos', '/dashboard', '/expenses', '/shifts', '/settings'] as $url) {
            $this->get($url)->assertOk();
        }
    }
}
