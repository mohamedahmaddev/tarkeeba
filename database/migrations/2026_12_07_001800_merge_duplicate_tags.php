<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * The first two batches of threads were tagged in the language they were
     * written in, so the same concept ended up as two rows: كحول and alcohol.
     * Merge each pair into one Arabic tag and keep the English word as the
     * alias, so both still resolve to the same tag.
     */
    public function up(): void
    {
        $pairs = [
            'كحول' => 'alcohol',
            'نسب' => 'ratio',
            'تعتيق' => 'resting',
            'أخطاء' => 'mistakes',
            'زيوت' => 'oils',
            'مبتدئين' => 'beginner',
            'تثبيت' => 'fixatives',
            'جلد' => 'skin',
            'سلامة' => 'safety',
            'سبراي' => 'spray',
            'موردين' => 'supplier',
            'عود' => 'oud',
            'سجلات' => 'records',
            'مسك' => 'musk',
            'عنبر' => 'amber',
        ];

        foreach ($pairs as $nameAr => $nameEn) {
            $canonical = DB::table('tags')->where('name', $nameAr)->first();

            if (! $canonical) {
                $id = DB::table('tags')->insertGetId([
                    'name' => $nameAr,
                    'name_en' => $nameEn,
                    'slug' => $this->slug($nameAr),
                    'questions_count' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $canonical = DB::table('tags')->where('id', $id)->first();
            } else {
                DB::table('tags')->where('id', $canonical->id)->update(['name_en' => $nameEn]);
            }

            // Everything that points at a duplicate now points at the canonical row.
            $duplicates = DB::table('tags')
                ->where('id', '!=', $canonical->id)
                ->where(function ($query) use ($nameEn) {
                    $query->where('name_en', $nameEn)
                        ->orWhere('name', $nameEn)
                        ->orWhere('name', ucfirst($nameEn));
                })
                ->get();

            foreach ($duplicates as $duplicate) {
                $questionIds = DB::table('question_tag')->where('tag_id', $duplicate->id)->pluck('question_id');

                foreach ($questionIds as $questionId) {
                    DB::table('question_tag')->updateOrInsert([
                        'question_id' => $questionId,
                        'tag_id' => $canonical->id,
                    ]);
                }

                DB::table('question_tag')->where('tag_id', $duplicate->id)->delete();
                DB::table('tags')->where('id', $duplicate->id)->delete();
            }
        }

        // The plural form that slipped in as its own tag.
        $suppliers = DB::table('tags')->where('name', 'suppliers')->first();
        $supplier = DB::table('tags')->where('name', 'موردين')->first();
        if ($suppliers && $supplier) {
            foreach (DB::table('question_tag')->where('tag_id', $suppliers->id)->pluck('question_id') as $questionId) {
                DB::table('question_tag')->updateOrInsert([
                    'question_id' => $questionId,
                    'tag_id' => $supplier->id,
                ]);
            }
            DB::table('question_tag')->where('tag_id', $suppliers->id)->delete();
            DB::table('tags')->where('id', $suppliers->id)->delete();
        }

        foreach (DB::table('tags')->pluck('id') as $tagId) {
            $count = DB::table('question_tag')->where('tag_id', $tagId)->count();
            DB::table('tags')->where('id', $tagId)->update(['questions_count' => $count]);
        }
    }

    public function down(): void
    {
        // Merging tags is not reversed: the alias stays on the surviving row.
    }

    private function slug(string $name): string
    {
        $slug = app(\App\Services\Slugger::class)->base($name);

        return $slug;
    }
};
