<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The team answers named the Egyptian brands in Latin letters inside Arabic
 * sentences. The group writes them in Arabic, and that is what a member types
 * into the search box, so the two answers that list the market names say them
 * the way the community says them.
 *
 * The seeded threads are not re-created once they exist, so this has to be done
 * to the rows themselves.
 */
return new class extends Migration
{
    private const REPLACEMENTS = [
        'المسمّى في مصر: Biokim 96%، Pyramid 96%، «كحول عطارين»، Crystal 96%' => 'المسمّى في مصر: «بيو كيم 96%»، «بيراميدز 96%»، «كحول عطارين»، «كريستال 96%»',
        'بأسماء معروفة زي Biokim وPyramid' => 'بأسماء معروفة زي بيو كيم وبيراميدز',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('answers')) {
            return;
        }

        foreach (self::REPLACEMENTS as $from => $to) {
            DB::table('answers')
                ->where('body', 'like', '%'.$from.'%')
                ->orderBy('id')
                ->chunkById(200, function ($rows) use ($from, $to) {
                    foreach ($rows as $row) {
                        DB::table('answers')->where('id', $row->id)->update([
                            'body' => str_replace($from, $to, $row->body),
                        ]);
                    }
                });
        }
    }

    public function down(): void
    {
        // The Latin spelling was the mistake, not the data.
    }
};
