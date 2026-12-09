<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Two additions that let a conversation keep going:
 * - a comment can answer another comment, one level deep (replies to a reply
 *   join the same thread instead of growing a tree);
 * - a question can be about one alcohol entry, so the alcohol page carries its
 *   own questions and answers.
 *
 * Plain indexed columns rather than foreign keys: SQLite cannot add a foreign
 * key to an existing table, and the tests run the whole migration set on it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('comments', function (Blueprint $table) {
            $table->unsignedBigInteger('parent_id')->nullable()->index();
        });

        Schema::table('questions', function (Blueprint $table) {
            $table->unsignedBigInteger('alcohol_brand_id')->nullable()->index();
            $table->unsignedBigInteger('alcohol_type_id')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('comments', function (Blueprint $table) {
            $table->dropColumn('parent_id');
        });

        Schema::table('questions', function (Blueprint $table) {
            $table->dropColumn(['alcohol_brand_id', 'alcohol_type_id']);
        });
    }
};
