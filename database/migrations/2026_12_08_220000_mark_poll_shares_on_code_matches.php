<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('code_house_matches', function (Blueprint $table) {
            // mixing = a share of oil in the blend; poll_share = a house's
            // share of the votes in a group poll. The two must never be read
            // as the same number.
            $table->string('ratio_kind', 20)->default('mixing');
        });

        Schema::table('perfume_codes', function (Blueprint $table) {
            $table->unsignedInteger('poll_options')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('code_house_matches', function (Blueprint $table) {
            $table->dropColumn('ratio_kind');
        });

        Schema::table('perfume_codes', function (Blueprint $table) {
            $table->dropColumn('poll_options');
        });
    }
};
