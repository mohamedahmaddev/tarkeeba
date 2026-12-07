<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('formula_id')->constrained('formulas')->cascadeOnDelete();
            $table->foreignId('author_id')->constrained('users')->cascadeOnDelete();
            $table->string('label', 120);
            $table->string('slug', 140);
            $table->date('mixed_on')->nullable();
            $table->decimal('bottle_size_value', 12, 3)->nullable();
            $table->foreignId('bottle_size_unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->decimal('batch_size_value', 12, 3)->nullable();
            $table->foreignId('batch_size_unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->string('alcohol_type', 120)->nullable();
            $table->decimal('alcohol_abv', 5, 2)->nullable();
            $table->boolean('water_included')->default(false);
            $table->unsignedInteger('rest_days')->nullable();
            $table->string('storage_place', 160)->nullable();
            $table->decimal('temperature_c', 5, 1)->nullable();
            $table->string('light_exposure', 40)->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_seeded')->default(false);
            $table->decimal('rating_avg', 3, 2)->default(0);
            $table->unsignedInteger('rating_count')->default(0);
            $table->timestamps();

            $table->unique(['formula_id', 'slug']);
            $table->index('author_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('batches');
    }
};
