<?php

namespace Database\Seeders;

use App\Models\AlcoholBrand;
use App\Services\Slugger;
use Illuminate\Database\Seeder;

/**
 * Brands of alcohol with the strength each one is sold at. A brand whose
 * strength was never stated keeps an empty cell: a guessed number is worse
 * than a blank one.
 */
class AlcoholBrandsSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['name_ar' => 'بيراميدز كيميكالز', 'strength' => '96% و99%', 'position' => 10],
            ['name_ar' => 'فيوتشر فارما', 'strength' => '96%', 'position' => 20],
            ['name_ar' => 'العالمية', 'strength' => '95%', 'position' => 30],
            ['name_ar' => 'فيلار', 'strength' => '97%', 'position' => 40],
            ['name_ar' => 'أرومايكا', 'strength' => null, 'position' => 50],
        ];

        $slugger = app(Slugger::class);

        foreach ($rows as $row) {
            $existing = AlcoholBrand::query()->where('name_ar', $row['name_ar'])->first();

            AlcoholBrand::query()->updateOrCreate(
                ['name_ar' => $row['name_ar']],
                $row + [
                    'is_seeded' => true,
                    'slug' => $existing?->slug
                        ?: $slugger->unique($row['name_ar'], AlcoholBrand::class, $existing?->id),
                ]
            );
        }
    }
}
