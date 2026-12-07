<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Editorial accounts run by the site. They are chipped as team
            // everywhere their name appears, so nobody mistakes them for a maker.
            $table->boolean('is_team')->default(false)->after('is_seeded');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_team');
        });
    }
};
