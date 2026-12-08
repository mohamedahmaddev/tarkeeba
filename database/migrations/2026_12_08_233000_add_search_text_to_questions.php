<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The near-duplicate check compares a new title against every published
 * question, not just the newest ones, so it needs the folded title to search
 * on instead of loading the whole table into memory.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->string('search_text', 500)->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->dropColumn('search_text');
        });
    }
};
