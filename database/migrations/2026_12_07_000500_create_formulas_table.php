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
            $table->decimal('oil_percent', 5, 2)->nullable();
            $table->string('alcohol_type', 64)->nullable();
            $table->decimal('alcohol_percent', 5, 2)->nullable();
            $table->decimal('water_percent', 5, 2)->nullable();
            $table->text('additives')->nullable();
            $table->unsignedInteger('maceration_days')->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 16)->default('published');
            $table->boolean('is_featured')->default(false);
            $table->unsignedInteger('views')->default(0);
            $table->decimal('rating_avg', 3, 2)->default(0);
            $table->unsignedInteger('rating_count')->default(0);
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
