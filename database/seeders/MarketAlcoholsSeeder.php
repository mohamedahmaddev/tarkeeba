<?php

namespace Database\Seeders;

use App\Models\AlcoholType;
use Illuminate\Database\Seeder;

/**
 * The alcohol names makers in the group actually use. Strength is written
 * only where the group gave it; where it was shown as a photo or a brand
 * with no number, it stays empty instead of being guessed.
 */
class MarketAlcoholsSeeder extends Seeder
{
    public function run(): void
    {
        $source = 'مجموعة الجامع الاحمر العامة، ٨ ديسمبر ٢٠٢٦';

        $rows = [
            [
                'slug' => 'your-farm',
                'name_ar' => 'يورو فارم',
                'name_en' => 'Euro Farm',
                'strength' => null,
                'status' => 'works',
                'summary_ar' => 'اسم كحول بيتذكر في اختيارات الصنّاع جوه المجموعة، ومكتوب عندهم «يورو فارم» (وبيتكتب كمان «يور فارم»). مفيش تركيز مكتوب في المنشورات، والاسم بيظهر في صورة أو كماركة بس.',
                'summary_en' => 'An alcohol brand named in makers\' choices in the group, written «يورو فارم» there (also seen as «يور فارم»). No strength is written in the posts; it appears by photo or by brand only.',
                'report_ar' => 'بيتذكر جنب بيراميدز والماوردي لما حد يسأل «أشترى كحول منين».',
                'report_en' => 'It comes up next to Pyramid and Al-Mawardi when someone asks where to buy alcohol.',
                'source_note' => $source,
                'position' => 20,
            ],
            [
                'slug' => 'al-mawardi',
                'name_ar' => 'الماوردي',
                'name_en' => 'Al-Mawardi',
                'strength' => null,
                'status' => 'works',
                'summary_ar' => 'اسم كحول تاني بيتذكر في نفس الأسئلة. التركيز مش مكتوب في المنشورات.',
                'summary_en' => 'Another alcohol brand named in the same questions. Strength is not written in the posts.',
                'report_ar' => 'نفس سياق يورو فارم: بيتذكر كخيار شراء، من غير رقم.',
                'report_en' => 'Same context as Your Farm: named as a buying option, with no figure.',
                'source_note' => $source,
                'position' => 21,
            ],
            [
                'slug' => 'al-alamia-99',
                'name_ar' => 'العالمية',
                'name_en' => 'Al-Alamia',
                'strength' => '99%',
                'status' => 'works',
                'summary_ar' => 'كحول بيتكتب عنه إنه بيتحخفف بمية مقطرة من ٩٩٪ لـ٩٦٪ قبل الاستخدام.',
                'summary_en' => 'An alcohol reported as being cut with distilled water from 99% down to 96% before use.',
                'report_ar' => 'الطريقة اللي بتتكرر: تشتري لتر ٩٩٪، وتخففه بمية مقطرة لـ٩٦٪. أما مدة التعتيق فالناس منقسمة: في ناس بتقول التركيبة بقت شغالة بعد ٣-٤ أيام من غير ما تخفي الريحة، وفي ناس بتأكد إن أقل من شهر مش حكم. والنصيحة اللي بتتكرر: اشتري لتر وجرب بدل إزازة واحدة.',
                'report_en' => 'The repeated practice: buy a litre of 99%, cut it to 96%, and leave the blend to age three months. Some advise buying a litre to test rather than a single bottle.',
                'source_note' => $source,
                'position' => 22,
            ],
        ];

        foreach ($rows as $row) {
            AlcoholType::query()->updateOrCreate(['slug' => $row['slug']], $row + ['is_seeded' => true]);
        }
    }
}
