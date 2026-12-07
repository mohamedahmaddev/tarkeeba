<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('observations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained('batches')->cascadeOnDelete();
            $table->foreignId('author_id')->constrained('users')->cascadeOnDelete();
            $table->date('observed_at')->nullable();
            $table->unsignedInteger('days_after_mix')->nullable();
            $table->decimal('longevity_hours', 5, 2)->nullable();
            $table->unsignedTinyInteger('projection')->nullable();
            $table->unsignedTinyInteger('sillage')->nullable();
            $table->string('colour', 60)->nullable();
            $table->string('cloudiness', 24)->nullable();
            $table->boolean('sediment')->nullable();
            $table->boolean('stains')->nullable();
            $table->string('skin_reaction', 160)->nullable();
            $table->boolean('would_repeat')->nullable();
            $table->text('verdict')->nullable();
            $table->boolean('is_seeded')->default(false);
            $table->timestamps();

            $table->index(['batch_id', 'observed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('observations');
    }
};
