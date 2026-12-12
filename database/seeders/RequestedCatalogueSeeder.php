<?php

namespace Database\Seeders;

use App\Models\Oil;
use App\Models\Section;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

final class RequestedCatalogueSeeder extends Seeder
{
    public function run(): void
    {
        $section = Section::query()->where('slug', 'tarkeebat')->firstOrFail();
        DB::transaction(function () use ($section): void {
            $oil = Oil::query()->where('slug', 'zara-gold')
                ->orWhereIn('name', ['زارا جولد', 'زارا غولد', 'Zara Gold'])
                ->orWhereRaw('lower(name_en) = ?', ['zara gold'])->first();
            if (! $oil) {
                $oil = Oil::create([
                    'slug' => 'zara-gold', 'name' => 'زارا جولد', 'name_en' => 'Zara Gold',
                    'kind' => 'clone', 'section_id' => $section->id, 'is_published' => true,
                    'description' => 'اسم بيتباع بيه تركيب مستوحى في السوق المصري. الاسم لوحده مش كفاية نعرف الإصدار المقصود من عطور زارا أو مكونات الزيت وتركيزه.',
                ]);
            }
            $oil->sources()->firstOrCreate(
                ['url' => 'https://alsadenperfumes.com/products/zara-gold'],
                ['platform' => 'السادن للعطور', 'region' => 'مصر', 'is_seeded' => true,
                    'note' => 'المصدر بيثبت الاسم المتداول، مش إصدار العطر الأصلي أو مكونات الزيت.', 'captured_at' => '2026-12-12'],
            );
        }, 3);
    }
}
