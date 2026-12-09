<?php

namespace Database\Seeders;

use App\Models\House;
use App\Models\PerfumeCode;
use Illuminate\Database\Seeder;

/**
 * Which house makers name as closest for a given original code, taken from
 * the public group «مستلزمات وعطور الجامع الاحمر». Every row says how strong
 * its evidence is: a head-to-head comparison, a repeated answer, one answer,
 * candidates with no winner, a mention with no verdict, or an open question.
 * Nothing here is a member's wording: the notes are our own summary.
 */
class CodeMatchSeeder extends Seeder
{
    private const SOURCE = 'مجموعة الجامع الاحمر العامة، ٨ ديسمبر ٢٠٢٦';

    public function run(): void
    {
        foreach ($this->codes() as $position => $code) {
            $record = PerfumeCode::query()->updateOrCreate(
                ['slug' => $code['slug']],
                [
                    'name' => $code['name'],
                    'name_en' => $code['name_en'] ?? null,
                    'evidence' => $code['evidence'],
                    'note_ar' => $code['note_ar'] ?? null,
                    'note_en' => $code['note_en'] ?? null,
                    'source_note' => self::SOURCE,
                    'is_seeded' => true,
                    'position' => $position + 1,
                    'poll_options' => $code['poll_options'] ?? null,
                    'poll_sample' => $code['poll_sample'] ?? null,
                ]
            );

            $record->matches()->delete();

            foreach ($code['matches'] ?? [] as $index => $match) {
                $record->matches()->create([
                    'house_id' => $this->houseId($match[0]),
                    'house_name' => $match[0],
                    'ratio' => $match[1] ?? null,
                    'ratio_percent' => $match[2] ?? null,
                    'ratio_kind' => $match[7] ?? 'mixing',
                    'stance' => $match[3] ?? 'candidate',
                    'mentions' => $match[4] ?? 1,
                    'note_ar' => $match[5] ?? null,
                    'note_en' => $match[6] ?? null,
                    'is_seeded' => true,
                    'position' => $index + 1,
                ]);
            }
        }
    }

    private function houseId(string $name): ?int
    {
        $base = trim(preg_replace('/\s+(الفاخر|السوبر|برفيوم HQ)$/u', '', $name));

        return House::query()
            ->where('name', $name)
            ->orWhere('name', $base)
            ->value('id');
    }

    /** @return array<int, array<string, mixed>> */
    private function codes(): array
    {
        return [
            [
                'slug' => 'sauvage',
                'name' => 'سوفاج',
                'name_en' => 'Sauvage',
                'evidence' => 'poll',
                'poll_options' => 24,
                'poll_sample' => 'استفتاء مفتوح، والنسب دي وقت القراية',
                'note_ar' => 'استفتاء في المجموعة على أقرب بيت للكود، فيه ٢٤ خيار. الأرقام دي آراء الأعضاء، يعني حصة كل بيت من أصوات التصويت، مش نسب تركيب.',
                'note_en' => "A group poll on the closest house for this code, with 24 options. The numbers are members' vote shares, not mixing ratios.",
                'matches' => [
                    ['لوزي', '21%', 21, 'candidate', 1, null, null, 'poll_share'],
                    ['فيلامورا', '20%', 20, 'candidate', 1, null, null, 'poll_share'],
                    ['فروما السوبر', '16%', 16, 'candidate', 1, null, null, 'poll_share'],
                    ['ادوريشن بريميم', '8%', 8, 'candidate', 1, null, null, 'poll_share'],
                    ['Ese', '5%', 5, 'candidate', 1, null, null, 'poll_share'],
                    ['اسنس برفيوم HQ', '5%', 5, 'candidate', 1, null, null, 'poll_share'],
                    ['اتراكتيف', '4%', 4, 'candidate', 1, null, null, 'poll_share'],
                    ['موليهاوزن الفاخر', '4%', 4, 'candidate', 1, null, null, 'poll_share'],
                    ['زاميش', '3%', 3, 'candidate', 1, null, null, 'poll_share'],
                    ['كيما فلور', '2%', 2, 'candidate', 1, null, null, 'poll_share'],
                    ['شرفان با نافع', '2%', 2, 'candidate', 1, null, null, 'poll_share'],
                    ['وائل شيبوب', '2%', 2, 'candidate', 1, null, null, 'poll_share'],
                    ['سولو عطور الكعبة', '2%', 2, 'candidate', 1, null, null, 'poll_share'],
                    ['لابرون', '2%', 2, 'candidate', 1, null, null, 'poll_share'],
                    ['جيفودان', '1%', 1, 'candidate', 1, null, null, 'poll_share'],
                    ['MM AROMAS', '1%', 1, 'candidate', 1, null, null, 'poll_share'],
                    ['اونلي', '1%', 1, 'candidate', 1, null, null, 'poll_share'],
                    ['Eurofragance', '1%', 1, 'candidate', 1, null, null, 'poll_share'],
                    ['MP', '0%', 0, 'candidate', 1, null, null, 'poll_share'],
                    ['بيور اسنس', '0%', 0, 'candidate', 1, null, null, 'poll_share'],
                    ['لوتس', '0%', 0, 'candidate', 1, null, null, 'poll_share'],
                    ['رفتلات', '0%', 0, 'candidate', 1, null, null, 'poll_share'],
                    ['HM', '0%', 0, 'candidate', 1, null, null, 'poll_share'],
                    ['شركه سينس', '0%', 0, 'candidate', 1, null, null, 'poll_share'],
                ],
            ],
            [
                'slug' => 'rosendo-mateo',
                'name' => 'روسنتو ماتيو 5',
                'name_en' => 'Rosendo Mateu 5',
                'evidence' => 'poll',
                'poll_options' => 9,
                'poll_sample' => 'عينة صغيرة: ٣ أصوات بس',
                'note_ar' => 'استفتاء تاني على أقرب بيت للكود، فيه ٩ خيارات، بس اللي صوت ٣ بس. الأرقام آراء الأعضاء مش نسب تركيب، والعينة صغيرة فمتاخدهاش كحكم نهائي.',
                'note_en' => "Another poll on the closest house for the code, with 9 options and only 3 votes cast. The numbers are members' vote shares, not mixing ratios, and the sample is small.",
                'matches' => [
                    ['لابرون', '38%', 38, 'candidate', 1, null, null, 'poll_share'],
                    ['لوتس', '18%', 18, 'candidate', 1, null, null, 'poll_share'],
                    ['اكسبريشن', '9%', 9, 'candidate', 1, null, null, 'poll_share'],
                    ['لارين', '9%', 9, 'candidate', 1, null, null, 'poll_share'],
                    ['موليهاوزن الفاخر', '9%', 9, 'candidate', 1, null, null, 'poll_share'],
                    ['GF', '8%', 8, 'candidate', 1, null, null, 'poll_share'],
                    ['Eps', '5%', 5, 'candidate', 1, null, null, 'poll_share'],
                    ['ساجا', '2%', 2, 'candidate', 1, null, null, 'poll_share'],
                    ['innovation fragrances', '2%', 2, 'candidate', 1, null, null, 'poll_share'],
                ],
            ],
            [
                'slug' => 'good-fire',
                'name' => 'جود فاير',
                'name_en' => 'Good Fire',
                'evidence' => 'repeated',
                'note_ar' => 'النسبة مكتوبة ٢٠ لكل ١٠٠، والكلام اتكرر في بوست تاني.',
                'note_en' => 'The ratio is written as 20 parts per 100, and the answer repeats in a second thread.',
                'matches' => [
                    ['لابرون', '20/100', 20, 'closest', 2],
                ],
            ],
            [
                'slug' => 'el-thaer',
                'name' => 'الثائر',
                'name_en' => 'El Thaer',
                'evidence' => 'repeated',
                'note_ar' => '٢٨٪ اتقالت لدفعة شتا بتتعتيق شهر قبل الحكم. وفي عضو تاني جرب ٢٥٪ وقال مفيش ثبات ولا فواحان، فالنسبتين مكتوبين هنا.',
                'note_en' => '28% was quoted for a winter batch aged a month before judging. Another member mixed 25% and reported neither longevity nor projection, so both figures are shown.',
                'matches' => [
                    ['لابرون', '28%', 28, 'closest', 1, 'لدفعة شتا بتتعتيق شهر.'],
                    ['لابرون', '25%', 25, 'far', 1, 'صاحبها قال مفيش ثبات ولا فواحان.'],
                ],
            ],
            [
                'slug' => 'invictus-elixir',
                'name' => 'انفكتوس اليكسير',
                'name_en' => 'Invictus Elixir',
                'evidence' => 'candidates',
                'note_ar' => 'بيتين بنسبة مختلفة: واحد نظيف بس خفيف ومحتاج نسبة عالية، والتاني تقيل وثابت بعد شهر تعتيق.',
                'note_en' => 'Two houses at different strengths: one clean but light and needing a high percentage, the other heavy and stable after a month.',
                'matches' => [
                    ['ابرا', 'عالي، من غير نسبة محددة', null, 'closest', 1, 'نظيف بس خفيف، ومحتاج نسبة عالية.'],
                    ['لابرون', '٢٠٪ بالكتير', 20, 'closest', 1, 'تقيل وثابت بعد شهر تعتيق.'],
                ],
            ],
            [
                'slug' => 'alexandria-2',
                'name' => 'الكسندريا 2',
                'name_en' => 'Alexandria 2',
                'evidence' => 'single',
                'note_ar' => 'اتسأل عنه مع ريكاب وعود نوار، والرقم الوحيد اللي اتقال هو ٢٥٪.',
                'note_en' => 'Asked together with Recap and Oud Noir; the only figure given was 25%.',
                'matches' => [
                    ['لوزي', '25%', 25, 'closest'],
                ],
            ],
            [
                'slug' => 'olympia',
                'name' => 'اوليمبيا',
                'name_en' => 'Olympia',
                'evidence' => 'candidates',
                'note_ar' => 'إجابتين مختلفتين: بيت مع تعتيق شهرين، وبيت تاني من غير نسبة. مفيش فايز.',
                'note_en' => 'Two different answers: one house with two months of aging, another with no percentage. No winner.',
                'matches' => [
                    ['لوتس', null, null, 'candidate', 1, 'مع تعتيق شهرين.'],
                    ['التاج الملكي', null, null, 'candidate'],
                ],
            ],
            [
                'slug' => 'lomal-elixir',
                'name' => 'لومال الكسير',
                'name_en' => 'Lomal Elixir',
                'evidence' => 'candidates',
                'note_ar' => 'واحد عنده الأصلي بيقول إن جولدن مان بكود عالي فوق ٩٥٪ شايل الفانيليا الحلوة اللي في الأصلي، وإن زاميش فيه نوتة حادة مش عارف يجيبها منين. وواحد تاني عنده الأصلي بيستخدم زاميش ودولبرج. يعني في بيت متقدم في النقاش، بس ده أنف واحد قصاد أنف تاني، مش ترتيب.',
                'note_en' => 'Someone who owns the original says the high جولدن مان code carries the original sweet vanilla and that زاميش has a harsh note he cannot place; another owner of the original uses زاميش and Dolberg. One house leads that thread, but it is one nose against another, not a ranking.',
                'matches' => [
                    ['جولدن مان', null, null, 'closest', 1, 'كود عالي فوق ٩٥٪، والفانيليا الحلوة بتاعة الأصلي بتبان فيه.'],
                    ['زاميش', null, null, 'candidate', 1, 'مستخدم عند واحد عنده الأصلي، وفي رأي تاني فيه نوتة حادة.'],
                ],
            ],
            [
                'slug' => 'valentino-extra-dose',
                'name' => 'فلانتينو اكسترا دوز (حريمي)',
                'name_en' => 'Valentino Extra Dose',
                'evidence' => 'candidates',
                'note_ar' => 'بيت اتسمى مباشرة، وبيت تاني اتسمى لعيلة سيمفوني / بورن إن روما إنتنس بنسبة ٢٥٪.',
                'note_en' => 'One house named directly, another named for the Symphonie / Born in Roma Intense family at 25%.',
                'matches' => [
                    ['جولدن مان', null, null, 'closest'],
                    ['لابرون', '25%', 25, 'candidate', 1, 'لعيلة سيمفوني / بورن إن روما إنتنس.'],
                ],
            ],
            [
                'slug' => 'bianco-latte',
                'name' => 'بيانكو لاتيه',
                'name_en' => 'Bianco Latte',
                'evidence' => 'single',
                'note_ar' => 'بيت واحد اتقال، وبيوصفوه إنه ممتاز، من غير بديل تاني.',
                'note_en' => 'One house named, described as excellent, with no second option.',
                'matches' => [
                    ['لوزي', null, null, 'closest'],
                ],
            ],
            [
                'slug' => 'harsh-flame',
                'name' => 'هرش لهب',
                'name_en' => 'Harsh Flame',
                'evidence' => 'mentioned',
                'note_ar' => 'اللي اتكتب سؤال عن نسخة البيت، والردود كانت اهتمام مش حكم على القرب.',
                'note_en' => 'What was written is a question about that house\'s version; the replies were interest, not verdicts on closeness.',
                'matches' => [
                    ['Ese', null, null, 'candidate'],
                ],
            ],
            [
                'slug' => 'imperial-valley',
                'name' => 'امبريال فالي',
                'name_en' => 'Imperial Valley',
                'evidence' => 'candidates',
                'note_ar' => 'أول اقتراح كان لابرون، وبعدين اتراكتيف اتسمى أحسن امبريال في السوق من واحد جرّبه بنفسه، واتكرر مرتين. أول سعر حقيقي في اللي اتجمع ٨١٠٠، والبيع من ٥٠ جم وطالع، ومش واضح السعر لكام جرام بالظبط. مفيش نسبة تركيب متسجلة لأي بيت.',
                'note_en' => 'لابرون was the first suggestion, then اتراكتيف was called the best Imperial on the market by someone reporting first-hand use, and named twice. The first real price in the pull is 8100, sold from 50 g upward, with the weight behind that price not stated. No mixing ratio is recorded for either house.',
                'matches' => [
                    ['اتراكتيف', null, null, 'closest', 2, 'أحسن امبريال في السوق حسب تجربة مباشرة، واتسمى مرتين.'],
                    ['لابرون', null, null, 'candidate', 1, 'الاقتراح الأول قبل ما اتراكتيف يتسمى.'],
                ],
            ],
            [
                'slug' => 'nakos',
                'name' => 'ناكوس',
                'name_en' => 'Nakos',
                'evidence' => 'candidates',
                'note_ar' => 'التلات بيوت اتقالوا كترشيحات في إجابة واحدة، من غير ما حد يرجّح واحد.',
                'note_en' => 'All three houses were offered as candidates in one answer, with no winner.',
                'matches' => [
                    ['لارين', null, null, 'candidate'],
                    ['لوزي', null, null, 'candidate'],
                    ['جولدن مان', null, null, 'candidate'],
                ],
            ],
            ['slug' => 'amwag-silver-oud', 'name' => 'امواج سيلفر عود', 'name_en' => 'Amwag Silver Oud', 'evidence' => 'open', 'note_ar' => 'اتسأل عنه ومفيش إجابة محفوظة.'],
            ['slug' => 'black-xs', 'name' => 'بلاك x.s', 'name_en' => 'Black XS', 'evidence' => 'open', 'note_ar' => 'اتسأل عنه في بوست مع تلات أكواد تانية، ومفيش إجابة محفوظة.'],
            ['slug' => 'lapidus', 'name' => 'لابيدوس', 'name_en' => 'Lapidus', 'evidence' => 'open', 'note_ar' => 'اتسأل عنه ومفيش إجابة محفوظة.'],
            ['slug' => 'pink-sugar', 'name' => 'بينك شوجر', 'name_en' => 'Pink Sugar', 'evidence' => 'open', 'note_ar' => 'اتسأل عنه ومفيش إجابة محفوظة.'],
            ['slug' => 'arabian-tonka', 'name' => 'اربيان تونكا', 'name_en' => 'Arabian Tonka', 'evidence' => 'open', 'note_ar' => 'اتسأل عنه ومفيش إجابة محفوظة.'],
            ['slug' => 'le-male', 'name' => 'لو ميل', 'name_en' => 'Le Male', 'evidence' => 'open', 'note_ar' => 'اتسأل عنه ومفيش إجابة محفوظة.'],
            ['slug' => 'black-afgano', 'name' => 'بلاك افغانو', 'name_en' => 'Black Afgano', 'evidence' => 'open', 'note_ar' => 'اتسأل عنه ومفيش إجابة محفوظة.'],
        ];
    }
}
