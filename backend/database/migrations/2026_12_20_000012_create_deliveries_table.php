<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained();
            $table->foreignId('driver_id')->constrained('users');
            $table->foreignId('assigned_by')->constrained('users');
            $table->enum('status', ['assigned', 'out_for_delivery', 'delivered', 'failed_attempt', 'returned']);
            $table->decimal('cash_collected', 10, 3)->nullable();
            $table->string('failure_reason')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deliveries');
    }
};
