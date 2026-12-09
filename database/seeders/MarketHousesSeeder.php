<?php

namespace Database\Seeders;

use App\Models\House;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * The houses makers in the Egyptian clone trade name when they say which
 * house is closest for a code. The names come from what people actually
 * wrote in the public group; the one-line description and the source line
 * are ours. No area, no address, no rating is invented for any of them.
 */
class MarketHousesSeeder extends Seeder
{
    public function run(): void
    {
        $source = 'المصدر: مجموعة الجامع الاحمر العامة، ٨ ديسمبر ٢٠٢٦';

        $houses = [
            ['لابرون', 'Labron', 'بيت زيوت (جوكرات) بيتكرر اسمه أكتر من غيره في إجابات «أنهي بيت أقرب».'],
            ['لوزي', 'Lozy', 'بيت زيوت بيتذكر كأقرب بيت في أكتر من كود، وبينسبوا له نسب مكتوبة بالأرقام.'],
            ['جولدن مان', 'Golden Man', 'بيت بيتوصف بكود عالي وتشابه فوق ٩٥٪ في كود لومال الكسير.'],
            ['ابرا', 'Abra', 'بيت بيتوصف بأنه نظيف بس خفيف، ومحتاج نسبة عالية في الخلط.'],
            ['لوتس', 'Lotus', 'بيت اتذكر مع أوليمبيا وتعتيق شهرين.'],
            ['موليهاوزن', 'Molyhausen', 'بيت بيتذكر في مقارنات سوفاج وروسنتو ماتيو بنسب صغيرة.'],
            ['ساجا', 'Saga', 'بيت ظهر في مقارنة روسنتو ماتيو بنسبة ٢٪.'],
            ['الشركسي', 'El-Sharkasy', 'بيت زيوت بيتكرر اسمه في أسئلة البيوت.'],
            ['ريكاب', 'Recap', 'بيت بيتسأل عنه مع أكواد الكسندريا وعود نوار.'],
            ['Ese', 'Ese', 'بيت ظهر في مقارنة سوفاج بنسبة ٥٪، وفي سؤال عن نسخته من هرش لهب.'],
            ['اتراكتيف', 'Attractive', 'بيت اتذكر كاختيار تاني بعد لابرون في امبريال فالي.'],
            ['لارين', 'Lareen', 'بيت ظهر في مقارنة روسنتو ماتيو (٩٪) وفي ترشيحات ناكوس.'],
            ['اكسبريشن', 'Expression', 'بيت ظهر في مقارنة روسنتو ماتيو بنسبة ٩٪.'],
            ['فروما', 'Froma', 'بيت ظهر في مقارنة سوفاج بنسبة ١٥٪.'],
            ['جيفودان', 'Givaudan', 'بيت ظهر في مقارنة سوفاج بنسبة ١٪.'],
            ['التاج الملكي', 'Al-Taj Al-Malaki', 'بيت اتذكر كاختيار في أوليمبيا.'],
            ['فيلامورا', 'Velmora', 'بيت بيتكتب كمان Velmora، وبيتكرر اسمه في أسئلة البيوت.'],
            ['اسنس', 'Essence', 'بيت زيوت بيتكرر اسمه في أسئلة البيوت.'],
            ['زاميش', 'Zamish', 'بيت اتوصف بأنه بعيد عن الأصلي في كود لومال الكسير.'],
            ['ادوريشن بريميم', 'Adoration Premium', 'بيت ظهر في استفتاء سوفاج بحصة ٨٪ من الأصوات.'],
            ['كيما فلور', 'Kima Flor', 'بيت ظهر في استفتاء سوفاج. مفيش نسبة خلط متسجلة له.'],
            ['اسنس برفيوم HQ', 'Essence Perfume HQ', 'بيت ظهر في استفتاء سوفاج. مفيش نسبة خلط متسجلة له.'],
            ['شرفان با نافع', 'Sharvan Ba Nafea', 'بيت ظهر في استفتاء سوفاج. مفيش نسبة خلط متسجلة له.'],
            ['بيور اسنس', 'Pure Essence', 'بيت ظهر في استفتاء سوفاج. مفيش نسبة خلط متسجلة له.'],
            ['MM AROMAS', 'MM AROMAS', 'بيت ظهر في استفتاء سوفاج. مفيش نسبة خلط متسجلة له.'],
            ['وائل شيبوب', 'Wael Shiboub', 'بيت ظهر في استفتاء سوفاج. مفيش نسبة خلط متسجلة له.'],
            ['رفتلات', 'Rafalat', 'بيت ظهر في استفتاء سوفاج. مفيش نسبة خلط متسجلة له.'],
            ['HM', 'HM', 'بيت ظهر في استفتاء سوفاج. مفيش نسبة خلط متسجلة له.'],
            ['سولو عطور الكعبة', 'Solo Attar Al-Kaaba', 'بيت ظهر في استفتاء سوفاج. مفيش نسبة خلط متسجلة له.'],
            ['اونلي', 'Only', 'بيت ظهر في استفتاء سوفاج. مفيش نسبة خلط متسجلة له.'],
            ['Eurofragance', 'Eurofragance', 'بيت ظهر في استفتاء سوفاج. مفيش نسبة خلط متسجلة له.'],
            ['شركه سينس', 'Sense Co', 'بيت ظهر في استفتاء سوفاج. مفيش نسبة خلط متسجلة له.'],
            ['Eps', 'Eps', 'بيت ظهر في استفتاء روسنتو ماتيو 5. مفيش نسبة خلط متسجلة له.'],
            ['GF', 'GF', 'بيت ظهر في استفتاء روسنتو ماتيو 5. مفيش نسبة خلط متسجلة له.'],
            ['innovation fragrances', 'Innovation Fragrances', 'بيت ظهر في استفتاء روسنتو ماتيو 5. مفيش نسبة خلط متسجلة له.'],
            ['MP', 'MP', 'بيت ظهر في استفتاء سوفاج من غير أي صوت.'],
            ['لافيور سنت', 'La Fiore Scent', 'اسم بيت/محل بيتذكر في أسئلة الشراء، مش بيت زيوت بذاته.'],
        ];

        // Most of these are local oil houses. Two are compound makers whose
        // concentrates the houses buy, one is a shop, and three are names with
        // nothing behind them yet, so the site labels them instead of calling
        // them all the same thing.
        $kinds = [
            'جيفودان' => House::KIND_COMPOUND,
            'Eurofragance' => House::KIND_COMPOUND,
            'لافيور سنت' => House::KIND_SHOP,
            'الشركسي' => House::KIND_UNCLEAR,
            'ريكاب' => House::KIND_UNCLEAR,
            'اسنس' => House::KIND_UNCLEAR,
        ];

        foreach ($houses as $index => [$name, $nameEn, $description]) {
            House::query()->updateOrCreate(
                ['slug' => Str::slug($nameEn)],
                [
                    'name' => $name,
                    'name_en' => $nameEn,
                    'kind' => $kinds[$name] ?? House::KIND_CLONE,
                    'description' => $description.' '.$source,
                    'is_verified' => false,
                ]
            );
        }
    }
}
