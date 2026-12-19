<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number', 20)->unique();
            $table->foreignId('customer_id')->constrained('users');
            $table->foreignId('merchant_id')->constrained('users');
            $table->enum('status', ['pending', 'accepted', 'prepared', 'out_for_delivery', 'delivered', 'rejected', 'cancelled', 'returned']);
            $table->decimal('subtotal', 10, 3);
            $table->decimal('delivery_fee', 10, 3);
            $table->decimal('total', 10, 3);
            $table->string('delivery_address');
            $table->string('reject_reason')->nullable();
            $table->timestamps();
            $table->index(['customer_id', 'status']);
            $table->index(['merchant_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
