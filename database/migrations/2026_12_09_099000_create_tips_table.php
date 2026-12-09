<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Short practical tips for someone making perfume at home: a line or two each,
 * grouped by topic, with the thread they came from when there is one.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tips', function (Blueprint $table) {
            $table->id();
            $table->string('topic', 40);
            $table->text('body');
            $table->string('source_url', 500)->nullable();
            $table->string('source_label', 200)->nullable();
            $table->foreignId('question_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('is_site_knowledge')->default(false);
            $table->unsignedInteger('position')->default(0);
            $table->boolean('is_published')->default(true);
            $table->boolean('is_seeded')->default(false);
            $table->timestamps();

            $table->index(['topic', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tips');
    }
};
