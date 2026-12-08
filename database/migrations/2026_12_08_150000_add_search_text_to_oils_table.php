<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('oils', function (Blueprint $table) {
            $table->text('search_text')->nullable();
        });

        // One statement rather than one UPDATE per row: this runs while the
        // app is booting, and the catalogue is a few thousand rows.
        $source = "lower(coalesce(name, '') || ' ' || coalesce(name_en, '') || ' ' || coalesce(origin, '') || ' ' || coalesce(cas, ''))";

        foreach ([['أ', 'ا'], ['إ', 'ا'], ['آ', 'ا'], ['ٱ', 'ا'], ['ى', 'ي'], ['ة', 'ه'], ['ک', 'ك'], ['ی', 'ي']] as [$from, $to]) {
            $source = "replace(".$source.", '".$from."', '".$to."')";
        }

        DB::statement('update oils set search_text = '.$source);
    }

    public function down(): void
    {
        Schema::table('oils', function (Blueprint $table) {
            $table->dropColumn('search_text');
        });
    }
};
