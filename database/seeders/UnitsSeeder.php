<?php

namespace Database\Seeders;

use App\Models\Unit;
use Illuminate\Database\Seeder;

class UnitsSeeder extends Seeder
{
    public function run(): void
    {
        $units = [
            ['code' => 'g', 'label_ar' => 'جرام', 'label_en' => 'g', 'dimension' => 'mass', 'to_base' => 1],
            ['code' => 'mg', 'label_ar' => 'ملليجرام', 'label_en' => 'mg', 'dimension' => 'mass', 'to_base' => 0.001],
            ['code' => 'kg', 'label_ar' => 'كيلو', 'label_en' => 'kg', 'dimension' => 'mass', 'to_base' => 1000],
            ['code' => 'ml', 'label_ar' => 'مل', 'label_en' => 'ml', 'dimension' => 'volume', 'to_base' => 1],
            ['code' => 'l', 'label_ar' => 'لتر', 'label_en' => 'L', 'dimension' => 'volume', 'to_base' => 1000],
            ['code' => 'drop', 'label_ar' => 'قطرة', 'label_en' => 'drop', 'dimension' => 'count', 'to_base' => 1],
            ['code' => 'part', 'label_ar' => 'جزء', 'label_en' => 'part', 'dimension' => 'count', 'to_base' => 1],
            ['code' => 'pct', 'label_ar' => '%', 'label_en' => '%', 'dimension' => 'ratio', 'to_base' => 1],
        ];

        foreach ($units as $unit) {
            Unit::query()->updateOrCreate(['code' => $unit['code']], $unit);
        }
    }
}
