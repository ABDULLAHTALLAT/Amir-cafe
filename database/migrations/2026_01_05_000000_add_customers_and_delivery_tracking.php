<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $t) {
            $t->id();
            $t->string('name', 100);
            $t->string('phone', 20)->unique();
            $t->string('password');
            $t->string('address', 200)->nullable(); // last delivery place, to fill the next order
            $t->decimal('lat', 10, 7)->nullable();
            $t->decimal('lng', 10, 7)->nullable();
            $t->rememberToken();
            $t->timestamps();
        });

        Schema::table('online_orders', function (Blueprint $t) {
            $t->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $t->decimal('lat', 10, 7)->nullable();
            $t->decimal('lng', 10, 7)->nullable();
            // Times estimated by the staff; they drive the customer's progress bar.
            $t->unsignedSmallInteger('prep_minutes')->nullable();
            $t->unsignedSmallInteger('delivery_minutes')->nullable();
            $t->timestamp('accepted_at')->nullable();
            $t->timestamp('dispatched_at')->nullable();
            $t->timestamp('completed_at')->nullable();
            $t->string('driver_name', 100)->nullable();
            $t->string('driver_phone', 20)->nullable();
            $t->uuid('driver_token')->nullable()->unique(); // secret link for the delivery person
            // Only the latest position is kept, and it is erased when the delivery ends.
            $t->decimal('driver_lat', 10, 7)->nullable();
            $t->decimal('driver_lng', 10, 7)->nullable();
            $t->timestamp('driver_seen_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('online_orders', function (Blueprint $t) {
            $t->dropConstrainedForeignId('customer_id');
            $t->dropUnique(['driver_token']);
            $t->dropColumn(['lat', 'lng', 'prep_minutes', 'delivery_minutes', 'accepted_at', 'dispatched_at', 'completed_at',
                'driver_name', 'driver_phone', 'driver_token', 'driver_lat', 'driver_lng', 'driver_seen_at']);
        });
        Schema::dropIfExists('customers');
    }
};
