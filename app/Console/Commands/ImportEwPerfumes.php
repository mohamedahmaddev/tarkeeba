<?php

namespace App\Console\Commands;

use App\Models\Oil;
use App\Models\Section;
use App\Models\Source;
use Illuminate\Console\Command;

/**
 * Inspired-by names as an Egyptian shop writes them, one row per product with
 * the product code and the page it was read from. A row is only created when
 * the catalogue does not already carry that name; no price is recorded.
 */
class ImportEwPerfumes extends Command
{
    protected $signature = 'oils:import-ew {--file=database/data/ew-oils.csv}';

    protected $description = 'Import the inspired-by names recorded from إي دبليو للعطور';

    public function handle(): int
    {
        $path = base_path($this->option('file'));

        if (! is_file($path)) {
            $this->error('missing file '.$path);

            return self::FAILURE;
        }

        $section = Section::query()->firstOrCreate(
            ['slug' => 'tarkeebat'],
            [
                'name_ar' => 'تركيبات عطرية',
                'name_en' => 'Perfume compositions',
                'description_ar' => 'تركيبات جاهزة مستوحاة من عطور معروفة، منقولة بأسمائها من محلات مصرية.',
                'is_active' => true,
                'position' => 90,
            ]
        );

        $handle = fopen($path, 'r');
        $header = fgetcsv($handle);
        $created = 0;
        $updated = 0;
        $skipped = 0;

        while (($row = fgetcsv($handle)) !== false) {
            $data = array_combine($header, $row);
            $slug = trim((string) ($data['slug'] ?? ''));
            $name = trim(html_entity_decode((string) ($data['name'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

            if ($slug === '' || $name === '') {
                continue;
            }

            $inspired = trim((string) ($data['inspired_by'] ?? ''));

            if ($inspired !== '' && $inspired === $name) {
                $inspired = '';
            }

            $oil = Oil::query()->firstOrNew(['slug' => $slug]);
            $exists = $oil->exists;

            if (! $exists && Oil::query()->where('name', $name)->exists()) {
                $skipped++;

                continue;
            }

            $oil->fill([
                'name' => $name,
                'kind' => ($data['kind'] ?? 'clone') === 'raw' ? 'raw' : 'clone',
                'inspired_by' => $inspired !== '' ? $inspired : null,
                'source_code' => trim((string) ($data['code'] ?? '')) !== '' ? trim((string) $data['code']) : null,
                'section_id' => $section->id,
                'is_published' => true,
            ]);

            if (! $exists) {
                $oil->is_reference = false;
            }

            $oil->save();
            $exists ? $updated++ : $created++;

            $url = trim((string) ($data['source_url'] ?? ''));

            if ($url !== '' && ! $oil->sources()->where('url', $url)->exists()) {
                Source::query()->create([
                    'sourceable_type' => $oil->getMorphClass(),
                    'sourceable_id' => $oil->id,
                    'url' => $url,
                    'platform' => 'إي دبليو للعطور',
                    'region' => 'مصر',
                    'note' => 'اسم المنتج وكوده كما يظهر في متجر إي دبليو للعطور',
                    'captured_at' => now()->toDateString(),
                ]);
            }
        }

        fclose($handle);

        $this->info('created '.$created.' · updated '.$updated.' · skipped as duplicate '.$skipped);

        return self::SUCCESS;
    }
}
