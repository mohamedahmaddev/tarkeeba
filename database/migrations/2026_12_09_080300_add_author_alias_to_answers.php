<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Whether the source published that name as an alias. Names are not imported
 * by default (the link already says who said it), but the flag travels with
 * the record so that a name kept in some future case can never be shown as a
 * real name when it is a nickname.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('answers', function (Blueprint $table) {
            $table->boolean('author_is_alias')->default(false)->after('author_role');
        });
    }

    public function down(): void
    {
        Schema::table('answers', function (Blueprint $table) {
            $table->dropColumn('author_is_alias');
        });
    }
};
