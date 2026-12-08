<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('perfume_codes', function (Blueprint $table) {
            // How big the poll was, so a 3-vote sample never reads like a
            // 24-option poll.
            $table->string('poll_sample')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('perfume_codes', function (Blueprint $table) {
            $table->dropColumn('poll_sample');
        });
    }
};
