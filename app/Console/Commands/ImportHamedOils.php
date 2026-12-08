<?php

namespace App\Console\Commands;

use App\Models\Oil;
use App\Models\Section;
use App\Models\Source;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * The names come from حامد للعطور's own shop, one row per product with the
 * shop's product code, so every entry has a source that can be opened.
 * No price is recorded here: the shop's prices are not our data to publish
 * and a row without an offer stays a catalogue entry.
 */
class ImportHamedOils extends Command
{
    protected $signature = 'oils:import-hamed {--file=database/data/hamed-oils.csv}';

    protected $description = 'Import the sourced oil and clone names recorded from حامد للعطور';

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

        while (($row = fgetcsv($handle)) !== false) {
            $data = array_combine($header, $row);
            $slug = trim((string) ($data['slug'] ?? ''));

            if ($slug === '') {
                continue;
            }

            $name = trim(html_entity_decode((string) ($data['name'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $inspired = trim((string) ($data['inspired_by'] ?? ''));

            // A row whose "inspired by" repeats its own name tells the reader nothing.
            if ($inspired !== '' && $inspired === $name) {
                $inspired = '';
            }

            $oil = Oil::query()->firstOrNew(['slug' => $slug]);
            $exists = $oil->exists;

            $oil->fill([
                'name' => $name,
                'kind' => ($data['kind'] ?? 'raw') === 'raw' ? 'raw' : 'clone',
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
                    'platform' => 'حامد للعطور',
                    'region' => 'مصر، العتبة',
                    'note' => 'اسم المنتج وكوده كما يظهر في متجر حامد للعطور',
                    'captured_at' => now()->toDateString(),
                ]);
            }
        }

        fclose($handle);

        $this->info('created '.$created.' · updated '.$updated);

        return self::SUCCESS;
    }
}
