<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Alcohol sold by brand, with the strength only. No pack size and no price:
 * the list answers "which alcohol, at what strength", nothing else.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alcohol_brands', function (Blueprint $table) {
            $table->id();
            $table->string('name_ar');
            $table->string('strength')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->boolean('is_seeded')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alcohol_brands');
    }
};
