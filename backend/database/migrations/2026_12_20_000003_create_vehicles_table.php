<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->string('make', 60);
            $table->string('model', 60);
            $table->smallInteger('model_year');
            $table->string('engine', 60);
            $table->string('trim', 60);
            $table->enum('fuel_type', ['petrol', 'diesel', 'hybrid', 'electric', 'lpg']);
            $table->timestamps();
            $table->unique(['make', 'model', 'model_year', 'engine', 'trim', 'fuel_type'], 'vehicles_variant_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
