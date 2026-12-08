<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('oils', function (Blueprint $table) {
            // The shop's own product code. Kept for the admin so a row can be
            // traced back to the shop, never shown to a visitor: these codes are
            // the shop's internal numbering, not a universal product code.
            $table->string('source_code')->nullable()->after('inspired_by');
        });
    }

    public function down(): void
    {
        Schema::table('oils', function (Blueprint $table) {
            $table->dropColumn('source_code');
        });
    }
};
