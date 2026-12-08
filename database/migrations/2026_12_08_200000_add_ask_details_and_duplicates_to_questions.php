<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            // A question closed as a repeat of an older one points at that one.
            $table->unsignedBigInteger('duplicate_of_id')->nullable()->index();
            // The formula the accepted answer attached, kept with the accept so
            // the thread still says which mix worked even if the answer changes.
            $table->unsignedBigInteger('accepted_formula_id')->nullable();
            // The perfume variables the ask form asks for.
            $table->json('details')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->dropColumn(['duplicate_of_id', 'accepted_formula_id', 'details']);
        });
    }
};
