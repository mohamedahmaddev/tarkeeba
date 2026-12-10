<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A trader is a shop or a raw-material supplier the group talks about. What
 * matters on its page is what it stocks, where it is when the post says so,
 * and the post the claim came from, so those live beside the house record.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('houses', function (Blueprint $table) {
            $table->string('area', 80)->nullable()->after('country');
            $table->string('stocks', 200)->nullable()->after('area');
            $table->string('source_url', 255)->nullable()->after('source_note');
        });
    }

    public function down(): void
    {
        Schema::table('houses', function (Blueprint $table) {
            $table->dropColumn(['area', 'stocks', 'source_url']);
        });
    }
};
