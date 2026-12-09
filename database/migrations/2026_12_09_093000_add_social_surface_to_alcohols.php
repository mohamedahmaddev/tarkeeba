<?php

use App\Models\AlcoholBrand;
use App\Services\Slugger;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Alcohols get the same social surface the questions have: a member rating and
 * a comment thread on each entry, brand or type. Nothing is prefilled. A score
 * only exists once a real member has rated, and seeded rows never count.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('alcohol_types', function (Blueprint $table) {
            $table->decimal('rating_avg', 3, 2)->default(0);
            $table->unsignedInteger('rating_count')->default(0);
        });

        Schema::table('alcohol_brands', function (Blueprint $table) {
            $table->string('slug')->nullable()->unique();
            $table->decimal('rating_avg', 3, 2)->default(0);
            $table->unsignedInteger('rating_count')->default(0);
        });

        $slugger = app(Slugger::class);

        foreach (DB::table('alcohol_brands')->whereNull('slug')->get() as $row) {
            DB::table('alcohol_brands')->where('id', $row->id)->update([
                'slug' => $slugger->unique((string) $row->name_ar, AlcoholBrand::class, (int) $row->id),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('alcohol_types', function (Blueprint $table) {
            $table->dropColumn(['rating_avg', 'rating_count']);
        });

        Schema::table('alcohol_brands', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn(['slug', 'rating_avg', 'rating_count']);
        });
    }
};
