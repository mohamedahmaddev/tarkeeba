<?php

namespace App\Console\Commands;

use App\Models\Oil;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Loads the reference catalogue from the pyrfume public data set (Leffingwell
 * table, MIT licensed). Name and CAS are facts; the family and the note are
 * ours, written from the odour labels, so no source prose is copied.
 */
class ImportReferenceOils extends Command
{
    protected $signature = 'oils:import-reference';

    protected $description = 'Load the reference material catalogue from database/data/materials.csv';

    private const FAMILIES = [
        'woody' => 'خشبي', 'wood' => 'خشبي', 'sandalwood' => 'خشبي', 'cedar' => 'خشبي',
        'floral' => 'زهري', 'flowery' => 'زهري', 'rose' => 'زهري', 'jasmine' => 'زهري',
        'fruity' => 'فواكه', 'fruit' => 'فواكه', 'apple' => 'فواكه', 'berry' => 'فواكه',
        'citrus' => 'حمضي', 'lemon' => 'حمضي', 'orange' => 'حمضي', 'bergamot' => 'حمضي',
        'green' => 'أخضر', 'grassy' => 'أخضر', 'herbal' => 'أعشاب', 'herbaceous' => 'أعشاب',
        'spicy' => 'توابل', 'spice' => 'توابل', 'clove' => 'توابل', 'cinnamon' => 'توابل',
        'musk' => 'مسكي', 'musky' => 'مسكي', 'amber' => 'عنبري', 'ambery' => 'عنبري',
        'resinous' => 'راتنجي', 'balsamic' => 'بلسمي', 'vanilla' => 'فانيليا',
        'sweet' => 'حلو', 'creamy' => 'كريمي', 'waxy' => 'شمعي',
        'smoky' => 'دخاني', 'smoke' => 'دخاني', 'burnt' => 'محروق', 'roasted' => 'محمص',
        'earthy' => 'ترابي', 'musty' => 'عفن', 'leather' => 'جلدي',
        'animal' => 'حيواني', 'animalic' => 'حيواني', 'powdery' => 'بودرة',
        'minty' => 'نعناعي', 'camphor' => 'كافور', 'medicinal' => 'طبي', 'phenolic' => 'فينولي',
        'alcoholic' => 'كحولي', 'ethereal' => 'أثيري', 'solvent' => 'مذيب', 'wine' => 'نبيتي',
        'nutty' => 'مكسرات', 'coconut' => 'جوز هند', 'lactonic' => 'لاكتوني', 'milky' => 'لبني',
        'sulfurous' => 'كبريتي', 'onion' => 'بصلي', 'garlic' => 'ثومي', 'fishy' => 'سمكي',
        'aquatic' => 'مائي', 'marine' => 'بحري', 'ozone' => 'أوزوني', 'metallic' => 'معدني',
        'tobacco' => 'تبغ', 'coffee' => 'قهوة', 'cocoa' => 'كاكاو', 'honey' => 'عسل',
    ];

    public function handle(): int
    {
        $path = database_path('data/materials.csv');

        if (! is_file($path)) {
            $this->warn('No materials.csv, nothing to import.');

            return self::SUCCESS;
        }

        $this->dropDuplicateReferenceRows();

        $handle = fopen($path, 'r');
        fgetcsv($handle);
        // Skip by material identity (name + CAS), not by slug: an earlier boot may
        // have created the same material under a suffixed slug, and a slug check
        // would then import it a second time.
        $known = Oil::query()->where('is_reference', true)
            ->get(['name', 'cas'])
            ->mapWithKeys(fn ($oil) => [$this->identity($oil->name, $oil->cas) => true]);
        $taken = Oil::query()->pluck('slug')->flip();
        $rows = [];
        $added = 0;

        while (($line = fgetcsv($handle)) !== false) {
            [$name, $cas, $labels] = array_pad($line, 3, '');
            $identity = $this->identity($name, $cas);

            if ($known->has($identity)) {
                continue;
            }

            $known[$identity] = true;
            $slug = $this->slugFor($name, $cas, $taken);

            [$family, $note] = $this->describe($labels);

            $rows[] = [
                'slug' => $slug,
                'name' => $name,
                'name_en' => $name,
                'cas' => $cas,
                'family' => $family,
                'origin' => 'pyrfume / Leffingwell (MIT)',
                'description' => $note,
                'is_reference' => true,
                'is_published' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            if (count($rows) >= 400) {
                Oil::query()->insert($rows);
                $added += count($rows);
                $rows = [];
            }
        }

        if ($rows) {
            Oil::query()->insert($rows);
            $added += count($rows);
        }

        fclose($handle);

        $this->info('Reference oils added: '.$added);

        return self::SUCCESS;
    }

    private function slugFor(string $name, string $cas, $taken): string
    {
        $base = Str::slug($name) ?: 'material-'.preg_replace('/[^0-9a-z]/i', '', $cas);
        $slug = $base;
        $i = 2;

        while ($taken->has($slug)) {
            $slug = $base.'-'.$i;
            $i++;
        }

        $taken[$slug] = true;

        return $slug;
    }

    /** @return array{0:string,1:string} */
    private function describe(string $labels): array
    {
        $words = array_values(array_filter(array_map('trim', explode('|', $labels))));
        $family = 'غير مصنف';
        $ar = [];

        foreach ($words as $word) {
            $key = strtolower($word);

            if ($family === 'غير مصنف' && isset(self::FAMILIES[$key])) {
                $family = self::FAMILIES[$key];
            }

            if (count($ar) < 3 && isset(self::FAMILIES[$key])) {
                $ar[] = self::FAMILIES[$key];
            }
        }

        $ar = array_values(array_unique($ar));
        $note = $ar
            ? 'مادة عطرية عائلة '.$family.'، وصفها المتكرر: '.implode('، ', $ar).'. مدخل مرجعي من بيانات pyrfume، مش معروض للبيع.'
            : 'مادة عطرية مدخل مرجعي من بيانات pyrfume، من غير وصف عائلي مسجل، مش معروضة للبيع.';

        return [$family, $note];
    }

    private function identity(string $name, ?string $cas): string
    {
        return mb_strtolower(trim($name)).'|'.trim((string) $cas);
    }

    /**
     * Remove reference rows that duplicate a material already present under the
     * same name and CAS. Only rows with no offers, no formula components and no
     * reviews are removed, so nothing a person contributed is touched.
     */
    private function dropDuplicateReferenceRows(): void
    {
        // One statement, not a loop per material: the live catalogue can hold
        // thousands of duplicate groups and a per-group round trip is too slow
        // for a boot-time seeder.
        $deleted = \Illuminate\Support\Facades\DB::delete("
            delete from oils
            where is_reference
              and id in (
                select o.id
                from oils o
                join (
                    select name, cas, min(id) as keep_id
                    from oils
                    where is_reference
                    group by name, cas
                    having count(*) > 1
                ) d on o.name = d.name and (o.cas = d.cas or (o.cas is null and d.cas is null))
                where o.id <> d.keep_id
                  and not exists (select 1 from oil_offers f where f.oil_id = o.id)
                  and not exists (select 1 from batch_components b where b.oil_id = o.id)
                  and not exists (select 1 from reviews r where r.reviewable_id = o.id and r.reviewable_type = 'oil')
              )
        ");

        if ($deleted > 0) {
            $this->info('Duplicate reference rows removed: '.$deleted);
        }
    }
}
