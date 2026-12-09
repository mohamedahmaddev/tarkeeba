<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A house in the market is not always a house that makes clone oils: two of the
 * names members vote for are compound makers, one is a shop, and three are names
 * with nothing behind them yet. The kind says which, so the site never presents
 * a compound supplier as a local oil house.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('houses', function (Blueprint $table) {
            $table->string('kind', 32)->default('clone_house')->after('name_en');
            $table->index('kind');
        });
    }

    public function down(): void
    {
        Schema::table('houses', function (Blueprint $table) {
            $table->dropIndex(['kind']);
            $table->dropColumn('kind');
        });
    }
};
