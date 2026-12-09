<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The fragrance a code is a clone of, with the page that says so. Every row
 * that has a name has a link next to it; the link was opened and checked.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('perfume_codes', function (Blueprint $table) {
            $table->string('original_name')->nullable()->after('name_en');
            $table->string('original_house')->nullable()->after('original_name');
            $table->string('original_source')->nullable()->after('original_house');
            $table->string('original_source_type', 24)->nullable()->after('original_source');
        });
    }

    public function down(): void
    {
        Schema::table('perfume_codes', function (Blueprint $table) {
            $table->dropColumn(['original_name', 'original_house', 'original_source', 'original_source_type']);
        });
    }
};
