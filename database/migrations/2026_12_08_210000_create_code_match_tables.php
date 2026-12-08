<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('perfume_codes', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('name_en')->nullable();
            // How much the entry is backed: a head-to-head comparison across
            // houses, a repeated answer, one answer, candidates with no winner,
            // or a question nobody answered yet.
            $table->string('evidence', 20)->default('open');
            $table->text('note_ar')->nullable();
            $table->text('note_en')->nullable();
            $table->string('source_note')->nullable();
            $table->boolean('is_seeded')->default(true);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
            $table->index(['evidence', 'position']);
        });

        Schema::create('code_house_matches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('perfume_code_id')->constrained()->cascadeOnDelete();
            $table->foreignId('house_id')->nullable()->constrained()->nullOnDelete();
            // The name as people write it, kept even when no house page exists.
            $table->string('house_name');
            $table->string('ratio')->nullable();
            $table->decimal('ratio_percent', 5, 2)->nullable();
            // closest | candidate | far
            $table->string('stance', 20)->default('candidate');
            $table->unsignedInteger('mentions')->default(1);
            $table->string('note_ar')->nullable();
            $table->string('note_en')->nullable();
            $table->boolean('is_seeded')->default(true);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
            $table->index(['perfume_code_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('code_house_matches');
        Schema::dropIfExists('perfume_codes');
    }
};
