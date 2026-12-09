<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * «خلطة» was everywhere in the site's own copy. The site's word for a recipe is
 * تركيبة, so the seeded text moves to it in place: the seeders that already ran
 * on this database wrote the old word, and their dedupe reads titles back, so a
 * row left with the old title would be seeded a second time.
 *
 * Names of specific mixes stay as the community calls them, and verbs stay
 * verbs: only the noun forms of the word are swapped.
 */
return new class extends Migration
{
    /** Mixes that are called by this name, so the name is the point. */
    private const NAMES = [
        'خلطة العروسة',
        'خلطة ألف ليلة وليلة',
        'خلطة صدف',
        'الخلطة الملكية',
        'بخلطة عشر سنين',
    ];

    private const PATTERN = '/(?<![\x{0621}-\x{064A}])((?:و|ب|ل|ف|ك)?(?:لل|ال)?)(خلطاتي|خلطات|خلطة|خلطتك|خلطتها|خلطتنا|خلطتهم|خلط)(?![\x{0621}-\x{064A}])/u';

    private const STEMS = [
        'خلطاتي' => 'تركيباتي',
        'خلطات' => 'تركيبات',
        'خلطة' => 'تركيبة',
        'خلطتك' => 'تركيبتك',
        'خلطتها' => 'تركيبتها',
        'خلطتنا' => 'تركيبتنا',
        'خلطتهم' => 'تركيبتهم',
        'خلط' => 'تركيب',
    ];

    /** @var array<string, array<int, string>> */
    private const COLUMNS = [
        'questions' => ['title', 'body'],
        'answers' => ['body'],
        'sections' => ['name_ar'],
        'houses' => ['description', 'source_note'],
        'oils' => ['description'],
        'alcohol_types' => ['summary_ar', 'report_ar'],
        'formulas' => ['title', 'summary', 'description'],
        'batches' => ['label', 'notes'],
        'tags' => ['description'],
        'reviews' => ['title', 'body'],
        'makers' => ['bio'],
        'oil_offers' => ['notes'],
        'batch_components' => ['note'],
        'sources' => ['note'],
        'users' => ['bio'],
    ];

    public function up(): void
    {
        foreach (self::COLUMNS as $table => $columns) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            $present = array_values(array_filter($columns, fn (string $column) => Schema::hasColumn($table, $column)));

            if ($present === []) {
                continue;
            }

            DB::table($table)->orderBy('id')->chunkById(200, function ($rows) use ($table, $present) {
                foreach ($rows as $row) {
                    $changes = [];

                    foreach ($present as $column) {
                        $value = $row->{$column} ?? null;

                        if (! is_string($value) || ! str_contains($value, 'خلط')) {
                            continue;
                        }

                        $next = $this->swap($value);

                        if ($next !== $value) {
                            $changes[$column] = $next;
                        }
                    }

                    if ($changes !== []) {
                        DB::table($table)->where('id', $row->id)->update($changes);
                    }
                }
            });
        }
    }

    public function down(): void
    {
        // The old wording is not restored: it was a wording mistake, not data.
    }

    private function swap(string $text): string
    {
        foreach (self::NAMES as $index => $name) {
            $text = str_replace($name, "\u{0000}{$index}\u{0000}", $text);
        }

        $text = preg_replace_callback(self::PATTERN, function (array $match) {
            return $match[1].self::STEMS[$match[2]];
        }, $text) ?? $text;

        foreach (self::NAMES as $index => $name) {
            $text = str_replace("\u{0000}{$index}\u{0000}", $name, $text);
        }

        return $text;
    }
};
