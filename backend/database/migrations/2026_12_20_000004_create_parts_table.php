<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('merchant_id')->constrained('users');
            $table->foreignId('category_id')->constrained();
            $table->string('name', 150);
            $table->string('oem_number', 60)->nullable();
            $table->text('description');
            $table->enum('condition_grade', ['excellent', 'good', 'fair', 'for_repair']);
            $table->decimal('price', 10, 3);
            $table->unsignedInteger('quantity');
            $table->enum('status', ['published', 'withdrawn', 'suspended']);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['category_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('parts');
    }
};
