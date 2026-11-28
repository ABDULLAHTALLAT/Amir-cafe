<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('username')->unique();
            $t->string('password');
            $t->string('role', 20)->default('cashier');
            $t->boolean('is_active')->default(true);
            $t->rememberToken();
            $t->timestamps();
        });
        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->string('name_ar');
            $t->string('name_en');
            $t->timestamps();
        });
        Schema::create('products', function (Blueprint $t) {
            $t->id();
            $t->foreignId('category_id')->constrained()->restrictOnDelete();
            $t->string('name_ar');
            $t->string('name_en');
            $t->string('icon', 16)->default('☕');
            $t->unsignedBigInteger('price');
            $t->unsignedBigInteger('cost')->default(0);
            $t->boolean('track_stock')->default(true);
            $t->integer('stock')->default(0);
            $t->unsignedInteger('low_stock_at')->default(5);
            $t->boolean('is_active')->default(true)->index();
            $t->timestamps();
        });
        Schema::create('invoices', function (Blueprint $t) {
            $t->id();
            $t->uuid('token')->unique();
            $t->string('number', 30)->nullable()->unique();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->string('customer_name')->nullable();
            $t->string('customer_phone', 30)->nullable();
            $t->string('payment_method', 20);
            $t->unsignedBigInteger('subtotal');
            $t->unsignedBigInteger('discount')->default(0);
            $t->decimal('tax_rate', 5, 2)->default(0);
            $t->unsignedBigInteger('tax')->default(0);
            $t->unsignedBigInteger('total');
            $t->unsignedBigInteger('paid');
            $t->unsignedBigInteger('change_due')->default(0);
            $t->string('status', 10)->default('paid')->index();
            $t->foreignId('voided_by')->nullable()->constrained('users');
            $t->timestamp('voided_at')->nullable();
            $t->string('void_reason')->nullable();
            $t->timestamps();
            $t->index('created_at');
        });
        Schema::create('invoice_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name_ar');
            $t->string('name_en');
            $t->unsignedBigInteger('price');
            $t->unsignedBigInteger('cost')->default(0);
            $t->unsignedInteger('quantity');
            $t->unsignedBigInteger('total');
            $t->boolean('tracked')->default(true);
        });
        Schema::create('stock_movements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('invoice_id')->nullable()->constrained()->nullOnDelete();
            $t->string('type', 20);
            $t->integer('quantity');
            $t->integer('balance_after');
            $t->string('note')->nullable();
            $t->timestamps();
        });
        Schema::create('settings', function (Blueprint $t) {
            $t->string('key')->primary();
            $t->text('value')->nullable();
        });
    }

    public function down(): void
    {
        foreach (['settings', 'stock_movements', 'invoice_items', 'invoices', 'products', 'categories', 'users'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
