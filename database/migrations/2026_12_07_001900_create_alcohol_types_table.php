<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alcohol_types', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name_ar');
            $table->string('name_en');
            $table->string('strength', 40)->nullable();
            $table->string('status', 20)->default('works');
            $table->text('summary_ar');
            $table->text('summary_en');
            $table->text('report_ar')->nullable();
            $table->text('report_en')->nullable();
            $table->string('source_note')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->boolean('is_seeded')->default(true);
            $table->timestamps();
            $table->index(['status', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alcohol_types');
    }
};
