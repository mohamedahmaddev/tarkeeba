<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The site's own community accounts. They carry the imported member answers so
 * a thread reads like the community answered it, and they say on their profile
 * that they are accounts and not the people who wrote the posts.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_community_account')->default(false)->after('is_team');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_community_account');
        });
    }
};
