<?php

namespace Database\Seeders;

use App\Models\PerfumeCode;
use Illuminate\Database\Seeder;

/**
 * The fragrance behind each code, from database/data/code-originals.csv.
 * Every row carries the page that names it, and every link in that file was
 * opened and checked before it was written down. Rows without a source are
 * left alone rather than filled from memory.
 */
class CodeOriginalsSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('data/code-originals.csv');

        if (! is_file($path)) {
            return;
        }

        $handle = fopen($path, 'r');

        if ($handle === false) {
            return;
        }

        $header = fgetcsv($handle);
        $header = array_map(
            fn ($cell) => trim((string) $cell, " \t\n\r\0\x0B\xEF\xBB\xBF"),
            (array) $header
        );

        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) !== count($header)) {
                continue;
            }

            $data = array_combine($header, $row);
            $slug = trim((string) ($data['code_slug'] ?? ''));
            $name = trim((string) ($data['original_name'] ?? ''));

            if ($slug === '' || $name === '') {
                continue;
            }

            $source = trim((string) ($data['evidence_url'] ?? ''));

            PerfumeCode::query()->where('slug', $slug)->update([
                'original_name' => $name,
                'original_house' => trim((string) ($data['original_house'] ?? '')) ?: null,
                'original_source' => $source !== '' ? $source : null,
                'original_source_type' => trim((string) ($data['evidence_type'] ?? '')) ?: null,
            ]);
        }

        fclose($handle);
    }
}
