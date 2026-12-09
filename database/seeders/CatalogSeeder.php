<?php

namespace Database\Seeders;

use App\Models\House;
use App\Models\Oil;
use App\Models\Section;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $author = User::query()->where('username', 'hatem_awad')->first() ?? User::query()->first();

        $oils = [
            ['عود هندي', 'Indian Oud', 'niche-oud', 'الهند', 'خشبي', 'خشب عود هندي معتّق، دخاني وحلو في نفس الوقت، ويحتاج تعتيقاً طويلاً.'],
            ['عود كمبودي', 'Cambodian Oud', 'niche-oud', 'كمبوديا', 'خشبي', 'عود كمبودي ناعم برائحة الفواكه المجففة، أقل دخاناً من الهندي.'],
            ['عود بورمي', 'Burmese Oud', 'niche-oud', 'ميانمار', 'خشبي', 'عود بورمي قوي، حلو وترابي، ويثبت ساعات طويلة.'],
            ['مسك أبيض', 'White Musk', 'niche-musk', 'الصين', 'مسكي', 'مسك أبيض نقي، نظيف وناعم، ويصلح لكل التركيبات تقريباً.'],
            ['مسك أسود', 'Black Musk', 'niche-musk', 'الهند', 'مسكي', 'مسك أسود دافئ بلمسة حيوانية خفيفة.'],
            ['مسك الغزال', 'Musk Al Ghazal', 'niche-musk', 'السعودية', 'مسكي', 'مسك غزال تقليدي، حلو وثابت، ويُستخدم في القاعدة.'],
            ['عنبر شرقي', 'Oriental Amber', 'niche-amber', 'الهند', 'راتنجي', 'عنبر راتنجي دافئ، أساس ممتاز للعطور الشرقية.'],
            ['زعفران', 'Saffron', 'niche-florals', 'إيران', 'زهري حار', 'زعفران إيراني مركّز، يعطي إحساساً معدنياً فخماً مع الورد.'],
            ['ورد طائفي', 'Taif Rose', 'niche-florals', 'السعودية', 'زهري', 'ورد طائفي مقطّر تقليدياً، أغلى من الدمشقي وأكثر نعومة.'],
            ['ورد دمشقي', 'Damask Rose', 'niche-florals', 'سوريا', 'زهري', 'ورد دمشقي كلاسيكي، حلو وعميق، وثباته جيد في الكحول.'],
            ['ياسمين مصري', 'Egyptian Jasmine', 'niche-florals', 'مصر', 'زهري أبيض', 'ياسمين مصري ثقيل وحلو، يفتح القلب في التركيبات الشرقية.'],
            ['زهر البرتقال', 'Neroli', 'niche-florals', 'تونس', 'زهري حمضي', 'نيرولي نقي، منعش ومرتفع النوتة، ويُستخدم بنسب صغيرة.'],
            ['صندل هندي', 'Indian Sandalwood', 'niche-woody', 'الهند', 'خشبي كريمي', 'صندل كريمي حليبي، ممتاز لتثبيت الزهور.'],
            ['خشب الأرز', 'Cedarwood', 'niche-woody', 'المغرب', 'خشبي جاف', 'أرز أطلسي جاف، يعطي هيكلاً خشبياً للتركيبة.'],
            ['نجيل الهند', 'Vetiver', 'niche-woody', 'هايتي', 'خشبي ترابي', 'فيتيفر ترابي مدخّن، وثباته من الأطول.'],
            ['باتشولي', 'Patchouli', 'niche-woody', 'إندونيسيا', 'خشبي ترابي', 'باتشولي خام، حلو ترابي، ويتحسن مع التعتيق.'],
            ['بخور عماني', 'Omani Bakhoor', 'niche-amber', 'عمان', 'راتنجي', 'بخور عماني مركّز، دخاني مع لمسة حلوة.'],
            ['لبان ذكر', 'Frankincense', 'niche-amber', 'عمان', 'راتنجي', 'لبان ذكر نقي، رائحة الكنيسة والخشب الجاف.'],
            ['فانيليا بوربون', 'Bourbon Vanilla', 'niche-gourmand', 'مدغشقر', 'جورماند', 'فانيليا بوربون كثيفة، حلوة كريمية، وتحتاج تخفيفاً.'],
            ['تونكا', 'Tonka Bean', 'niche-gourmand', 'فنزويلا', 'جورماند', 'تونكا لوزية حلوة، تثبت القاعدة وتضيف دفئاً.'],
            ['كاكاو', 'Cocoa Absolute', 'niche-gourmand', 'غانا', 'جورماند', 'كاكاو مطلق، مر وحلو، ويعطي عمقاً غير متوقع.'],
            ['برغموت', 'Bergamot', 'niche-florals', 'إيطاليا', 'حمضي', 'برغموت إيطالي، فاتح ومنعش، ويتبخر بسرعة في المقدمة.'],
            ['ليمون صقلي', 'Sicilian Lemon', 'niche-florals', 'إيطاليا', 'حمضي', 'ليمون صقلي حاد ونظيف، أفضل في التركيبات الصيفية.'],
            ['جلد مدبوغ', 'Leather Base', 'niche-leather', 'فرنسا', 'جلدي', 'قاعدة جلدية جافة، تُستخدم بجرعات صغيرة أويً.'],
        ];

        foreach ($oils as [$name, $nameEn, $sectionSlug, $origin, $family, $description]) {
            Oil::query()->firstOrCreate(
                ['slug' => Str::slug($nameEn)],
                [
                    'name' => $name,
                    'name_en' => $nameEn,
                    'section_id' => Section::query()->where('slug', $sectionSlug)->value('id'),
                    'origin' => $origin,
                    'family' => $family,
                    'description' => $description,
                    'created_by' => $author?->id,
                    'is_published' => true,
                ],
            );
        }

        $offers = [
            ['Indian Oud', 'abdul-samad-al-qurashi', 'دهن عود هندي', 'دهن عود', 3, 480, 'SAR'],
            ['Indian Oud', 'arabian-oud', 'Oud Hindi Premium', 'دهن عود', 6, 720, 'SAR'],
            ['Indian Oud', 'damascene-oud-house', 'عود هندي معتّق', 'زيت', 10, 950, 'EGP'],
            ['Cambodian Oud', 'arabian-oud', 'Oud Cambodi', 'دهن عود', 3, 890, 'SAR'],
            ['Cambodian Oud', 'ajmal', 'Cambodi Classic', 'زيت', 12, 420, 'AED'],
            ['White Musk', 'swiss-arabian', 'White Musk Oil', 'زيت', 12, 65, 'AED'],
            ['White Musk', 'zohour-al-ghaba', 'مسك أبيض مركّز', 'زيت', 10, 180, 'EGP'],
            ['Black Musk', 'rasasi', 'Black Musk', 'زيت', 12, 85, 'AED'],
            ['Taif Rose', 'abdul-samad-al-qurashi', 'ورد طائفي مركّز', 'دهن', 3, 640, 'SAR'],
            ['Damask Rose', 'robertet', 'Rose Damascena Absolute', 'مطلق', 5, 310, 'EUR'],
            ['Egyptian Jasmine', 'attaret-el-nil', 'ياسمين مصري مطلق', 'مطلق', 5, 950, 'EGP'],
            ['Saffron', 'givaudan', 'Saffron Extract', 'خلاصة', 10, 190, 'EUR'],
            ['Bourbon Vanilla', 'firmenich', 'Vanilla Bourbon', 'خلاصة', 10, 140, 'EUR'],
            ['Bourbon Vanilla', 'attaret-el-nil', 'فانيليا بوربون', 'زيت', 10, 620, 'EGP'],
            ['Tonka Bean', 'symrise', 'Tonka Absolute', 'مطلق', 5, 120, 'EUR'],
            ['Omani Bakhoor', 'damascene-oud-house', 'بخور عماني فاخر', 'راتنج', 20, 380, 'EGP'],
            ['Indian Sandalwood', 'givaudan', 'Sandalwood Oil', 'زيت', 10, 260, 'EUR'],
            ['Bergamot', 'robertet', 'Bergamot Essence', 'خلاصة', 50, 60, 'EUR'],
            ['Vetiver', 'firmenich', 'Vetiver Haiti', 'زيت', 10, 95, 'EUR'],
            ['Patchouli', 'symrise', 'Patchouli Heart', 'زيت', 10, 70, 'EUR'],
        ];

        foreach ($offers as [$oilEn, $houseSlug, $label, $concentration, $size, $price, $currency]) {
            $oil = Oil::query()->where('slug', Str::slug($oilEn))->first();
            $house = House::query()->where('slug', $houseSlug)->first();

            if (! $oil || ! $house) {
                continue;
            }

            $oil->offers()->firstOrCreate(
                ['house_id' => $house->id, 'label' => $label],
                [
                    'concentration' => $concentration,
                    'size_ml' => $size,
                    'price' => $price,
                    'currency' => $currency,
                    'created_by' => $author?->id,
                    'is_active' => true,
                ],
            );
        }
    }
}
