<?php

namespace Database\Seeders;

use App\Models\House;
use App\Models\Section;
use Illuminate\Database\Seeder;

class StructureSeeder extends Seeder
{
    public function run(): void
    {
        $tree = [
            ['niche', 'نيش', 'Niche', '🕌', 'عطور النيش الخام: زيوت نادرة وتركيزات عالية، من العود والمسك إلى الزهور والجلود.', 'Raw niche materials: rare oils at high concentration, from oud and musk to florals and leathers.', [
                ['oud', 'عود', 'Oud', 'أجود أنواع خشب العود: هندي، كمبودي، بورمي، وطرق تعتيقه.'],
                ['musk', 'مسك', 'Musk', 'المسك الأبيض والأسود ومسك الغزال، وثباته في القاعدة.'],
                ['amber', 'عنبر', 'Amber', 'العنبر الشرقي والرمادي، وخلطاته مع اللبان والبلسم.'],
                ['florals', 'زهور', 'Florals', 'ورد، ياسمين، زهر البرتقال، وطرق التقطير.'],
                ['woody', 'خشبي', 'Woody', 'صندل، أرز، نجيل الهند، وباتشولي.'],
                ['leather', 'جلد', 'Leather', 'الجلود الدخانية والجلد المدبوغ مع التوابل.'],
                ['gourmand', 'جورماند', 'Gourmand', 'فانيليا، تونكا، كاكاو، وكراميل.'],
            ]],
            ['blending', 'بلندنج', 'Blending', '⚗️', 'قواعد المزج: النسب، المثبتات، الكحولات، ومدة التعتيق.', 'The craft of mixing: ratios, fixatives, alcohols and maceration.', [
                ['basics', 'أساسيات البلندنج', 'Blending basics', 'الهرم العطري والنسب بين المقدمة والقلب والقاعدة.'],
                ['fixatives', 'مثبتات', 'Fixatives', 'DPG، مسك مثبت، صمغ اللبان، وزيوت التثبيت.'],
                ['alcohols', 'كحولات ومذيبات', 'Alcohols & solvents', 'الإيثانول بتركيزاته، IPM، والقواعد الزيتية.'],
                ['aging', 'تعتيق', 'Maceration & aging', 'كم يوم يحتاج كل نوع، وأثر الحرارة والضوء.'],
            ]],
            ['mixes', 'ميكسات', 'Mixes', '🧪', 'تركيبات جاهزة مجرّبة: شرقية، منعشة، صيفية وشتوية.', 'Ready blends people actually made: oriental, fresh, summer and winter.', [
                ['oriental', 'تركيبات شرقية', 'Oriental mixes', 'عود وعنبر ومسك بتوازن شرقي.'],
                ['fresh', 'تركيبات منعشة', 'Fresh mixes', 'حمضيات وأوزون للاستخدام اليومي.'],
                ['summer', 'تركيبات صيفية', 'Summer mixes', 'خفيفة، نسبة زيوت أقل، وثبات في الحر.'],
                ['winter', 'تركيبات شتوية', 'Winter mixes', 'قواعد ثقيلة دافئة للشتاء.'],
                ['experiments', 'تجارب', 'Experiments', 'محاولات جريئة ونتائجها، بالنجاح والفشل.'],
            ]],
        ];

        foreach ($tree as $position => [$slug, $ar, $en, $icon, $descAr, $descEn, $children]) {
            $root = Section::query()->firstOrCreate(
                ['slug' => $slug],
                [
                    'name_ar' => $ar,
                    'name_en' => $en,
                    'icon' => $icon,
                    'description_ar' => $descAr,
                    'description_en' => $descEn,
                    'position' => $position,
                    'is_active' => true,
                ],
            );

            foreach ($children as $index => [$childSlug, $childAr, $childEn, $childDesc]) {
                Section::query()->firstOrCreate(
                    ['slug' => $slug.'-'.$childSlug],
                    [
                        'parent_id' => $root->id,
                        'name_ar' => $childAr,
                        'name_en' => $childEn,
                        'description_ar' => $childDesc,
                        'description_en' => $childDesc,
                        'position' => $index,
                        'is_active' => true,
                    ],
                );
            }
        }

        $houses = [
            ['عبد الصمد القرشي', 'Abdul Samad Al Qurashi', 'السعودية', 'https://www.abdulsamadalqurashi.com', true],
            ['العربية للعود', 'Arabian Oud', 'السعودية', 'https://www.arabianoud.com', true],
            ['سويس أربيان', 'Swiss Arabian', 'الإمارات', 'https://www.swissarabian.com', true],
            ['رصاصي', 'Rasasi', 'الإمارات', 'https://www.rasasi.com', true],
            ['أجمل', 'Ajmal', 'الإمارات', 'https://www.ajmalperfumes.com', true],
            ['زهور الغابة', 'Zohour Al Ghaba', 'مصر', null, false],
            ['عطارة النيل', 'Attaret El Nil', 'مصر', null, false],
            ['بيت العود الدمشقي', 'Damascene Oud House', 'سوريا', null, false],
            ['Givaudan', 'Givaudan', 'سويسرا', 'https://www.givaudan.com', true],
            ['Firmenich', 'Firmenich', 'سويسرا', 'https://www.firmenich.com', true],
            ['Robertet', 'Robertet', 'فرنسا', 'https://www.robertet.com', true],
            ['Symrise', 'Symrise', 'ألمانيا', 'https://www.symrise.com', true],
        ];

        foreach ($houses as [$name, $nameEn, $country, $website, $verified]) {
            House::query()->firstOrCreate(
                ['slug' => \Illuminate\Support\Str::slug($nameEn)],
                [
                    'name' => $name,
                    'name_en' => $nameEn,
                    'country' => $country,
                    'website' => $website,
                    'is_verified' => $verified,
                ],
            );
        }
    }
}
