<?php

use App\Models\Product;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $t) {
            $t->string('description_ar', 300)->nullable();
            $t->string('description_en', 300)->nullable();
        });
        foreach (Product::query()->get() as $product) {
            $product->forceFill(Product::sampleDescription($product->name_en))->save();
        }

        // Orders sent by customers. They become an invoice only when the staff accept them.
        Schema::create('online_orders', function (Blueprint $t) {
            $t->id();
            $t->uuid('token')->unique();     // made by the phone: a double tap saves one order
            $t->uuid('tracking')->unique();  // secret address of the tracking page
            $t->string('order_type', 20);
            $t->string('table_number', 20)->nullable();
            $t->string('customer_name', 100)->nullable();
            $t->string('customer_phone', 30)->nullable();
            $t->string('address', 200)->nullable();
            $t->string('note', 200)->nullable();
            $t->string('status', 20)->default('pending')->index();
            $t->unsignedBigInteger('subtotal');
            $t->decimal('tax_rate', 5, 2)->default(0);
            $t->unsignedBigInteger('tax')->default(0);
            $t->unsignedBigInteger('total');
            $t->foreignId('invoice_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('reject_reason', 200)->nullable();
            $t->timestamps();
        });
        Schema::create('online_order_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('online_order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name_ar');
            $t->string('name_en');
            $t->unsignedBigInteger('price');
            $t->unsignedInteger('quantity');
            $t->string('note', 150)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('online_order_items');
        Schema::dropIfExists('online_orders');
        Schema::table('products', fn (Blueprint $t) => $t->dropColumn(['description_ar', 'description_en']));
    }
};
