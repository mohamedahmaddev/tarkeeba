<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('makers', function (Blueprint $table) {
            $table->unsignedSmallInteger('group_mentions')->default(0)->after('address');
            $table->string('group_mentions_note')->nullable()->after('group_mentions');
        });
    }

    public function down(): void
    {
        Schema::table('makers', function (Blueprint $table) {
            $table->dropColumn(['group_mentions', 'group_mentions_note']);
        });
    }
};
