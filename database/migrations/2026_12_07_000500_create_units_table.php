<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('label_ar', 64);
            $table->string('label_en', 64);
            $table->string('dimension', 16); // mass | volume | count | ratio
            $table->decimal('to_base', 14, 6)->default(1); // grams, millilitres, pieces, 1 for ratio
            $table->boolean('is_custom')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('units');
    }
};
