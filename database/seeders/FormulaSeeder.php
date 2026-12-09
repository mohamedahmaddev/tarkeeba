<?php

namespace Database\Seeders;

use App\Models\Formula;
use App\Models\Oil;
use App\Models\Section;
use App\Models\User;
use App\Services\BatchService;
use App\Services\ObservationService;
use App\Services\Slugger;
use Illuminate\Database\Seeder;

class FormulaSeeder extends Seeder
{
    public function run(): void
    {
        $slugger = app(Slugger::class);
        $batchService = app(BatchService::class);
        $observationService = app(ObservationService::class);

        $formulas = [
            [
                'title' => 'عود هندي نيش — تعتيق 45 يوم',
                'author' => 'yasmin_attar',
                'section' => 'niche-oud',
                'oil' => 'Indian Oud',
                'summary' => 'أفضل نتيجة وصلت لها بعد سبع محاولات: العود يذوب على ثلاث مراحل، وأتركه أسبوعاً في مكان مظلم قبل الصندل.',
                'language' => 'ar',
                'batch' => ['label' => 'النسخة اللي استقرّيت عليها', 'mixed_on' => '2026-09-14', 'alcohol_type' => 'إيثانول 96%', 'alcohol_abv' => 96, 'rest_days' => 45, 'storage_place' => 'درج مقفول بعيد عن الضوء'],
                'components' => [
                    ['role' => 'oil', 'name' => 'Indian Oud', 'amount_value' => 11, 'unit' => 'g'],
                    ['role' => 'oil', 'name' => 'Indian Sandalwood', 'amount_value' => 2, 'unit' => 'g'],
                    ['role' => 'alcohol', 'name' => 'إيثانول 96%', 'amount_value' => 36, 'unit' => 'ml'],
                    ['role' => 'additive', 'name' => 'قطرة DPG لكل 10 مل', 'amount_text' => 'قطرة لكل 10 مل'],
                ],
                'observation' => ['observed_at' => '2026-10-29', 'longevity_hours' => 9, 'projection' => 4, 'verdict' => 'بعد 45 يوم العود بقى أنعم والفوحان ثابت أربع ساعات كاملة على الجلد.'],
                'featured' => true,
            ],
            [
                'title' => 'مسك أبيض + عنبر — تركيبة قاعدة',
                'author' => 'omar_farouk',
                'section' => 'blending-basics',
                'oil' => 'White Musk',
                'summary' => 'A simple base I keep coming back to: white musk over amber, no fixative needed at this ratio.',
                'language' => 'en',
                'batch' => ['label' => 'Third try, 22%', 'mixed_on' => '2026-10-02', 'alcohol_type' => 'perfumer alcohol 96%', 'alcohol_abv' => 96, 'rest_days' => 21],
                'components' => [
                    ['role' => 'oil', 'name' => 'White Musk', 'amount_value' => 4.4, 'unit' => 'g'],
                    ['role' => 'oil', 'name' => 'Amber accord', 'amount_value' => 1.6, 'unit' => 'g'],
                    ['role' => 'alcohol', 'name' => 'perfumer alcohol 96%', 'amount_value' => 21, 'unit' => 'ml'],
                ],
                'observation' => ['observed_at' => '2026-10-23', 'longevity_hours' => 6, 'projection' => 3, 'verdict' => 'Soft for the first hour, then settles close to the skin for the rest of the day.'],
            ],
            [
                'title' => 'تجربة فاشلة: 35% زيت بدون تعتيق',
                'author' => 'mohamed',
                'section' => 'blending-ratios',
                'oil' => 'Indian Oud',
                'summary' => 'رفعت الزيت لـ35% وعبّيت فوراً. النتيجة: ريحة كحول قوية وثبات أقل من نسخة 22%.',
                'language' => 'ar',
                'batch' => ['label' => 'المحاولة اللي فشلت', 'mixed_on' => '2026-11-01', 'alcohol_type' => 'إيثانول 99%', 'alcohol_abv' => 99, 'rest_days' => 0],
                'components' => [
                    ['role' => 'oil', 'name' => 'Indian Oud', 'amount_value' => 17.5, 'unit' => 'g'],
                    ['role' => 'alcohol', 'name' => 'إيثانول 99%', 'amount_value' => 32.5, 'unit' => 'ml'],
                ],
                'observation' => ['observed_at' => '2026-11-02', 'longevity_hours' => 2, 'projection' => 2, 'would_repeat' => false, 'verdict' => 'كحول 99% طاير أويً، والزيت الزيادة خنق الريحة بدل ما يقويها.'],
            ],
        ];

        foreach ($formulas as $row) {
            $author = User::query()->where('username', $row['author'])->first();
            $section = Section::query()->where('slug', $row['section'])->first();
            $oil = Oil::query()->where('name', 'like', '%'.$row['oil'].'%')->first();

            if (! $author) {
                continue;
            }

            $formula = Formula::query()->create([
                'slug' => $slugger->unique($row['title'], Formula::class),
                'title' => $row['title'],
                'author_id' => $author->id,
                'section_id' => $section?->id,
                'oil_id' => $oil?->id,
                'summary' => $row['summary'],
                'language' => $row['language'],
                'status' => Formula::STATUS_PUBLISHED,
                'is_featured' => (bool) ($row['featured'] ?? false),
                'published_at' => now(),
            ]);

            $batch = $batchService->create($formula, $author, $row['batch'], $row['components'], [
                ['key' => 'water_bath', 'value' => 'no', 'group' => 'process'],
            ]);

            $observationService->create($batch, $author, $row['observation']);
        }
    }
}
