<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->enum('role', ['customer', 'merchant', 'driver', 'admin']);
            $table->string('name', 100);
            $table->string('phone', 20)->unique();
            $table->string('password');
            $table->string('city', 60);
            $table->enum('status', ['active', 'pending', 'suspended']);
            // Added to the Milestone 3 ERD so notifications use the user's language.
            $table->string('locale', 5)->default('ar');
            $table->string('delivery_address')->nullable();
            $table->string('store_name', 120)->nullable();
            $table->string('commercial_reg_no', 40)->nullable()->unique();
            $table->decimal('rating', 2, 1)->nullable();
            $table->boolean('is_available')->nullable();
            $table->string('device_token')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
