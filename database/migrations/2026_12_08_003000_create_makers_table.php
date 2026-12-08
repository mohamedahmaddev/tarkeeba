<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('makers', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('name_en')->nullable();
            $table->string('kind')->default('brand');
            $table->string('area_slug')->nullable();
            $table->string('founded')->nullable();
            $table->string('website')->nullable();
            $table->text('bio')->nullable();
            $table->text('known_for')->nullable();
            $table->json('sources')->nullable();
            $table->boolean('is_verified')->default(false);
            $table->boolean('is_seeded')->default(true);
            $table->timestamps();

            $table->index('area_slug');
        });

        Schema::create('maker_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('maker_id')->constrained('makers')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('body')->nullable();
            $table->timestamps();

            $table->unique(['maker_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maker_reviews');
        Schema::dropIfExists('makers');
    }
};
