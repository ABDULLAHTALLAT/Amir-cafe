<?php

use App\Models\Product;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $t) {
            $t->string('image')->nullable();
        });
        // Products that already exist get the sample picture that matches their name.
        foreach (Product::query()->get() as $product) {
            if ($image = Product::sampleImage($product->name_en)) {
                $product->forceFill(['image' => $image])->save();
            }
        }

        // Shops that saved the first default name get the new one; a custom name is left alone.
        foreach (['name_ar' => ['كافيه أمير', 'أورورا'], 'name_en' => ['Amir Cafe', 'AURORA']] as $key => [$old, $new]) {
            DB::table('settings')->where('key', $key)->where('value', $old)->update(['value' => $new]);
        }

        // One opened bag of beans, followed until it is weighed and closed.
        Schema::create('bean_batches', function (Blueprint $t) {
            $t->id();
            $t->foreignId('ingredient_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            // Holds the ingredient id while open and NULL after closing: one open bag per bean.
            $t->unsignedBigInteger('open_key')->nullable()->unique();
            $t->unsignedInteger('weight');
            $t->unsignedBigInteger('start_movement_id')->default(0);
            $t->unsignedInteger('leftover')->nullable();
            $t->bigInteger('sold_grams')->nullable();
            $t->bigInteger('cups')->nullable();
            $t->bigInteger('recorded_loss')->nullable();
            $t->bigInteger('closing_loss')->nullable();
            $t->timestamp('closed_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bean_batches');
        Schema::table('products', fn (Blueprint $t) => $t->dropColumn('image'));
    }
};
