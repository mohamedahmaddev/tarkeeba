<?php

use App\Support\SearchText;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The folded title the duplicate check searches on only arrives through the
 * model, so every question that was seeded before that column existed carries
 * nothing there. The check reads candidates with a LIKE on this column, which
 * means it was quietly finding no repeat at all for those questions. Fill it
 * in from the title once, here.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('questions')
            ->select('id', 'title')
            ->whereRaw("coalesce(search_text, '') = ''")
            ->orderBy('id')
            ->chunk(200, function ($rows): void {
                foreach ($rows as $row) {
                    DB::table('questions')
                        ->where('id', $row->id)
                        ->update(['search_text' => SearchText::normalize((string) $row->title)]);
                }
            });
    }

    public function down(): void
    {
        // Nothing to undo: the value is derived from the title and the model
        // keeps it in step from here on.
    }
};
