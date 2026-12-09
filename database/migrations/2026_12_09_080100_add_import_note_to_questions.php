<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What the harvesting record says about itself: a relative date instead of an
 * absolute one, a comment deliberately left out (a supplier advert, for
 * instance). Kept so a batch can be audited for what it dropped, not only for
 * what it kept.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->text('import_note')->nullable()->after('import_batch');
        });
    }

    public function down(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->dropColumn('import_note');
        });
    }
};
