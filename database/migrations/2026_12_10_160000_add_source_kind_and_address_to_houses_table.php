<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Where a trader record came from decides the chip it carries: a group post
 * and a public trade listing are different claims. The street address is kept
 * for the admin to check against, not shown on the public page.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('houses', function (Blueprint $table) {
            $table->string('source_kind', 16)->nullable()->after('source_url');
            $table->string('address', 255)->nullable()->after('area');
        });
    }

    public function down(): void
    {
        Schema::table('houses', function (Blueprint $table) {
            $table->dropColumn(['source_kind', 'address']);
        });
    }
};
