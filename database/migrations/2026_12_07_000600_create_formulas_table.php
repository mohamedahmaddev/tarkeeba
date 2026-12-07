<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('formulas', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->foreignId('author_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('section_id')->nullable()->constrained('sections')->nullOnDelete();
            $table->foreignId('oil_id')->nullable()->constrained('oils')->nullOnDelete();
            $table->string('accord', 120)->nullable();
            $table->text('summary')->nullable();
            $table->text('description')->nullable();
            $table->string('language', 2)->default('ar');
            $table->string('status', 16)->default('published');
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_seeded')->default(false);
            $table->unsignedInteger('views')->default(0);
            $table->unsignedInteger('batch_count')->default(0);
            $table->unsignedInteger('observation_count')->default(0);
            $table->decimal('rating_avg', 3, 2)->default(0);
            $table->unsignedInteger('rating_count')->default(0);
            $table->timestamp('last_observed_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'published_at']);
            $table->index('author_id');
            $table->index('section_id');
            $table->index('oil_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('formulas');
    }
};
