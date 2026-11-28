<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Raw materials. Quantities are whole grams, millilitres or pieces.
        Schema::create('ingredients', function (Blueprint $t) {
            $t->id();
            $t->string('name_ar');
            $t->string('name_en');
            $t->string('kind', 20)->index();
            $t->string('unit', 5);
            $t->bigInteger('stock')->default(0);
            $t->unsignedBigInteger('low_stock_at')->default(0);
            $t->unsignedBigInteger('cost_per_unit')->default(0); // piasters per kg, litre or piece
            $t->timestamps();
        });
        Schema::create('recipe_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->foreignId('ingredient_id')->constrained()->restrictOnDelete();
            $t->unsignedInteger('quantity');
            $t->unique(['product_id', 'ingredient_id']);
        });
        Schema::create('suppliers', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('phone', 30)->nullable();
            $t->string('address')->nullable();
            $t->timestamps();
        });
        Schema::create('purchases', function (Blueprint $t) {
            $t->id();
            $t->uuid('token')->unique();
            $t->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->date('purchased_at')->index();
            $t->unsignedBigInteger('total')->default(0);
            $t->string('note')->nullable();
            $t->timestamps();
        });
        Schema::create('purchase_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('purchase_id')->constrained()->cascadeOnDelete();
            $t->foreignId('ingredient_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name');
            $t->string('unit', 5);
            $t->unsignedBigInteger('quantity');
            $t->unsignedBigInteger('total');
        });
        Schema::create('ingredient_movements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('ingredient_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('invoice_id')->nullable()->constrained()->nullOnDelete();
            $t->string('type', 20)->index();
            $t->bigInteger('quantity');
            $t->bigInteger('balance_after');
            $t->bigInteger('value')->default(0); // cost of this movement in piasters
            $t->string('note')->nullable();
            $t->timestamps();
        });
        // What each sold line really consumed, so cancelling restores the exact amounts.
        Schema::create('invoice_item_ingredients', function (Blueprint $t) {
            $t->id();
            $t->foreignId('invoice_item_id')->constrained()->cascadeOnDelete();
            $t->foreignId('ingredient_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedBigInteger('quantity');
        });
        Schema::create('shifts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            // Holds the user id while open and NULL after closing: one open shift per user.
            $t->unsignedBigInteger('open_key')->nullable()->unique();
            $t->unsignedBigInteger('opening_cash')->default(0);
            $t->bigInteger('expected_cash')->nullable();
            $t->unsignedBigInteger('counted_cash')->nullable();
            $t->timestamp('closed_at')->nullable();
            $t->string('note')->nullable();
            $t->timestamps();
        });
        Schema::create('expenses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->foreignId('shift_id')->nullable()->constrained()->nullOnDelete();
            $t->string('category', 30);
            $t->unsignedBigInteger('amount');
            $t->date('spent_at')->index();
            $t->string('note')->nullable();
            $t->timestamps();
        });
        Schema::table('invoices', function (Blueprint $t) {
            $t->foreignId('shift_id')->nullable()->constrained()->nullOnDelete();
            $t->string('order_type', 20)->default('takeaway');
            $t->string('table_number', 20)->nullable();
            $t->string('note')->nullable();
        });
        Schema::table('invoice_items', function (Blueprint $t) {
            $t->string('note', 150)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('invoice_items', fn (Blueprint $t) => $t->dropColumn('note'));
        Schema::table('invoices', function (Blueprint $t) {
            $t->dropConstrainedForeignId('shift_id');
            $t->dropColumn(['order_type', 'table_number', 'note']);
        });
        foreach (['expenses', 'shifts', 'invoice_item_ingredients', 'ingredient_movements', 'purchase_items', 'purchases', 'suppliers', 'recipe_items', 'ingredients'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
