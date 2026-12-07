<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('batch_components', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained('batches')->cascadeOnDelete();
            $table->string('role', 24); // oil | alcohol | water | additive | fixative | solvent | other
            $table->foreignId('oil_id')->nullable()->constrained('oils')->nullOnDelete();
            $table->foreignId('oil_offer_id')->nullable()->constrained('oil_offers')->nullOnDelete();
            $table->string('name', 160)->nullable();
            $table->decimal('amount_value', 12, 3)->nullable();
            $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->string('amount_text', 120)->nullable();
            $table->decimal('percent_derived', 6, 2)->nullable();
            $table->decimal('density_g_ml', 6, 3)->nullable();
            $table->string('note', 255)->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->index('batch_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('batch_components');
    }
};
