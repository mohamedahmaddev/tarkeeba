<?php

namespace Database\Seeders;

use App\Models\Oil;
use Illuminate\Database\Seeder;

/**
 * The clones whose name states which perfume they follow, from
 * database/data/clone-originals.csv.
 *
 * Each row gets the original it follows and one honest line: what it is, that
 * it is not the original, and that we have no breakdown of what is inside it.
 * Nothing here claims to know how it smells, and a row that already has a
 * description is left alone.
 */
class CloneOriginalsSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('data/clone-originals.csv');

        if (! is_file($path)) {
            return;
        }

        $handle = fopen($path, 'r');

        if ($handle === false) {
            return;
        }

        $header = fgetcsv($handle);

        if ($header === false) {
            fclose($handle);

            return;
        }

        $index = array_flip($header);

        while (($row = fgetcsv($handle)) !== false) {
            $slug = $row[$index['slug']] ?? '';
            $original = $row[$index['original']] ?? '';

            if ($slug === '' || $original === '') {
                continue;
            }

            $oil = Oil::query()->where('slug', $slug)->first();

            if ($oil === null) {
                continue;
            }

            $oil->inspired_by = $original;

            if (blank($oil->description)) {
                $oil->description = 'تركيبة جواكر على غرار '.$original
                    .'، مش النسخة الأصلية ومش من الشركة اللي عملت العطر الأصلي.'
                    .' ومفيش عندنا تحليل لمكوناتها، والتركيز والسعر بيتغيروا من بائع لبائع.';
            }

            $oil->save();
        }

        fclose($handle);
    }
}
