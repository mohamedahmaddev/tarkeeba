<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attribute_definitions', function (Blueprint $table) {
            $table->id();
            $table->string('key', 80)->unique();
            $table->string('label_ar', 120);
            $table->string('label_en', 120);
            $table->string('value_type', 12)->default('text'); // text | number | bool | date
            $table->string('applies_to', 16)->default('batch'); // batch | observation | formula
            $table->string('unit', 40)->nullable();
            $table->boolean('is_promoted')->default(false);
            $table->unsignedInteger('usage_count')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('attributes', function (Blueprint $table) {
            $table->id();
            $table->string('attributable_type', 32);
            $table->unsignedBigInteger('attributable_id');
            $table->string('key', 80);
            $table->string('group', 16)->default('process'); // process | storage | environment | outcome | other
            $table->decimal('value_number', 14, 4)->nullable();
            $table->text('value_text')->nullable();
            $table->boolean('value_bool')->nullable();
            $table->date('value_date')->nullable();
            $table->string('unit', 40)->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->index(['attributable_type', 'attributable_id']);
            $table->index('key');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attributes');
        Schema::dropIfExists('attribute_definitions');
    }
};
