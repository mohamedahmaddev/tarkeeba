<?php

namespace Database\Seeders;

use App\Models\Maker;
use Illuminate\Database\Seeder;

/**
 * Curated directory of Egyptian perfume brands.
 *
 * Every row exists because a public source names it, and the source link is
 * printed on the profile. No invented bios, no invented formulas, no invented
 * reviews. The only source used so far is independent testing by EnterpriseAM
 * (2 Nov 2026), which also states each brand's weak points.
 */
class MakersSeeder extends Seeder
{
    public function run(): void
    {
        $tested = ['label' => 'EnterpriseAM: Making scents of local brands (2 نوفمبر 2026)', 'url' => 'https://enterpriseam.com/egypt/2026/11/02/making-scents-of-local-brands/'];

        $makers = [
            [
                'slug' => 'nspired',
                'name' => 'نسبايرد',
                'name_en' => 'Nspired',
                'website' => null,
                'bio' => "من أشهر البراندات المحلية الجديدة في مصر. بتعمل عطور مصرية ماشية على خطى عطور عالمية معروفة: Bella Vita على خطى La Vie Est Belle، وGreek Icon على خطى Olympéa، وBlack Sugar على خطى Black Opium.\n\nالأسعار من 485 لـ795 جنيه، وفيه استبدال أو استرجاع بعد ما تجرب الريحة. التقييم المستقل بيقول إن الريحة قريبة من الأصل، بس الثبات والفوحان أقل من العطر العالمي، وإن أول رشة بتكون تقيلة شوية قبل ما تستقر.",
                'known_for' => 'بدائل قريبة من عطور عالمية بسعر أقل، وسياسة استرجاع بعد التجربة.',
                'sources' => [$tested],
            ],
            [
                'slug' => 'nuit',
                'name' => 'نوي',
                'name_en' => 'Nuit',
                'website' => null,
                'bio' => "براند بنته صاحبه سلمى الخميسي، وبنى جمهوره على السوشيال ميديا وحكاية البراند نفسها. من أشهر عطوره Head Turner وBorn in Milano وRum.\n\nالتقييم المستقل بيقول إن أغلب السوق بيبيع بدائل، ونوي فيها حاجات أصلية مش نسخة، وإن مكوناتها نضيفة وبتسيب أثر على الهدوم. العيوب اللي اتقالت: الثبات لحد 3 ساعات على الهدوم، وبعض الأزايز بدأت تسرّب مع الوقت، والحجم 30 مل بس. السعر 855 جنيه.",
                'known_for' => 'عطور أصلية مش بدائل، وحكاية براند قايمة على فيديوهات صاحبتها.',
                'sources' => [$tested],
            ],
            [
                'slug' => 'breathe',
                'name' => 'بريث',
                'name_en' => 'Breathe',
                'website' => null,
                'bio' => "بيشتغل على زيوت عطرية سويسرية بتركيز عالي، وبيقول إنها اللي بتدي الثبات. من عطوره Cut a Dash وHead Over Heels، وفيه كمان جل معطر للجسم بيمشي مع العطر.\n\nالتقييم المستقل بيقول إن الثبات والفوحان أطول من المعتاد في السوق المحلي، وإن الخلطة متوازنة ومبتسيبش أثر على الهدوم. العيوب: أغلب الإصدارات شرقية وعود، فمش هتعجب اللي بيحب الزهري والخفيف، والأحجام 10 مل أو 80 مل ومفيش بينهم. السعر حوالي 1200 جنيه للـ80 مل.",
                'known_for' => 'ثبات طويل وزيوت سويسرية، مع جل معطر بيكمّل العطر.',
                'sources' => [$tested],
            ],
            [
                'slug' => 'siwa',
                'name' => 'سيوة',
                'name_en' => 'Siwa',
                'website' => null,
                'bio' => "متخصص في الخلطات الدافية الحلوة، عنده تركيبات من صنعه وبدائل مستوحاة من عطور عالمية. اللي اتجرب منه Layering Vanilla المستوحى من Vanilla 28 من كايالي.\n\nالتقييم المستقل بيقول إن الخلطة معمولة كويس وقريبة جدًا من الأصل، والفانيليا والسكر البني والتونكا والعنبر هما الأساس. وميزته إنه بيبيع تلات أحجام 30 و50 و100 مل، فتقدر تجرب بحجم صغير قبل ما تدفع في الكبير. العيب اللي اتقال: أول رشة فيها ريحة كحول حادة. الأسعار من 450 لـ1000 جنيه.",
                'known_for' => 'خلطات فانيليا وسكر دافية، وتلات أحجام تجرب بينهم.',
                'sources' => [$tested],
            ],
        ];

        $roundup = ['label' => 'This is Cairo: 15 من أفضل ماركات العطور المحلية (13 مايو 2024)', 'url' => 'https://www.thisiscairo.com/en/15682/smell-heavenly-15-of-the-best-local-egyptian-perfume-and-scent-brands'];

        $more = [
            ['slug' => 'rosetta-beauty', 'name' => 'روزيتا بيوتي', 'name_en' => 'Rosetta Beauty',
                'bio' => "من البراندات اللي ذكرها دليل This is Cairo في قائمة أفضل 15 براند عطور محلي. أشهر عطوره Rose Vanilla، والتغليف نفسه معمول بشكل شيك بيضيف إحساس فخم.",
                'known_for' => 'عطر Rose Vanilla والتغليف الأنيق.'],
            ['slug' => 'fratelli', 'name' => 'فراتيلي', 'name_en' => 'Fratelli',
                'bio' => "براند عطور رجالي وحريمي، وذكره الدليل كاختيار كويس كهدية للاتنين مع بعض.",
                'known_for' => 'عطور للرجال والستات تنفع هدية.'],
            ['slug' => 'noje', 'name' => 'نوجيه', 'name_en' => 'Noje',
                'bio' => "بيركز على بودي سبلاش وزبدة جسم، ومن أشهر روائحه Butterfly وRosalie، والفكرة إن الريحة تفضل معاك طول اليوم.",
                'known_for' => 'بودي سبلاش وزبدة جسم بروايح ثابتة.'],
            ['slug' => 'seven-secrets-cosmetics', 'name' => 'سيفن سيكرتس', 'name_en' => 'Seven Secrets Cosmetics',
                'bio' => "براند مصري في العطور ومستحضرات التجميل، وعطوره بتتباع في باقات هدايا، فبيختاروه للمناسبات والأعياد.",
                'known_for' => 'باقات عطور هدايا.'],
            ['slug' => 'wicks-and-more', 'name' => 'ويكس أند مور', 'name_en' => 'Wicks & More',
                'bio' => "بدأ بشمع معطر ووسّع بعدها لميستس للجسم والشعر.",
                'known_for' => 'شمع معطر وميستس للجسم والشعر.'],
            ['slug' => 'frag-egypt', 'name' => 'فراج إيجيبت', 'name_en' => 'Frag Egypt',
                'bio' => "بيشتغل على عطور مخصصة، يعني تختار ريحتك وتوصلك لحد البيت.",
                'known_for' => 'عطور مخصصة بتتوصّل للبيت.'],
            ['slug' => 'go-natural-egypt', 'name' => 'جو ناتشورال', 'name_en' => 'Go Natural Egypt',
                'bio' => "من أشهر عطوره Caribbean Coconut وMad Vanilla، وروايحه رايحة ناحية الاستوائي والحلو.",
                'known_for' => 'روايح استوائية زي Caribbean Coconut.'],
            ['slug' => 'hathor-organics', 'name' => 'حتحور أورجانيكس', 'name_en' => 'Hathor Organics',
                'bio' => "بيعمل عطور من مكونات طبيعية 100%، والتغليف صديق للبيئة، فهو الاختيار اللي بيدور على حاجة طبيعية.",
                'known_for' => 'مكونات طبيعية وتغليف صديق للبيئة.'],
            ['slug' => 'drills-natural-perfumes', 'name' => 'دريلز ناتشورال', 'name_en' => 'Drills Natural Perfumes',
                'bio' => "عطور مصنوعة بإيد من زيوت أساسية طبيعية، بديل للعطور اللي أساسها مواد صناعية.",
                'known_for' => 'عطور إيدوية من زيوت أساسية.'],
            ['slug' => 'desirs-fragrance', 'name' => 'ديزير فراجرانس', 'name_en' => 'Desirs Fragrance',
                'bio' => "عنده مدى واسع من الروائح من الفانيليا الحلوة للتبغ الحاد، والتغليف من الحاجات اللي بتتميز بيها.",
                'known_for' => 'مدى روائح واسع وتغليف جميل.'],
            ['slug' => 'eva-cosmetics', 'name' => 'إيفا كوزمتكس', 'name_en' => 'Eva Cosmetics',
                'bio' => "براند كبير في مستحضرات التجميل، ومنتجاته في العطور بودي سبلاش زي Gold Spell وCozy Dream.",
                'known_for' => 'بودي سبلاش زي Gold Spell.'],
            ['slug' => 'bubblzz', 'name' => 'بابلز', 'name_en' => 'Bubblzz',
                'bio' => "بيركز على عطور حريمي وروتين عناية بالريحة.",
                'known_for' => 'عطور حريمي.'],
            ['slug' => 'soul-and-more', 'name' => 'سول أند مور', 'name_en' => 'Soul and More',
                'bio' => "منتجاته بودي سبلاش بمدى واسع من الروائح الفواكه والزهور.",
                'known_for' => 'بودي سبلاش فواكه وزهور.'],
        ];

        foreach ($more as $entry) {
            $entry['kind'] = 'brand';
            $entry['sources'] = [$roundup];
            $makers[] = $entry;
        }

        // Shops and traders: the businesses that actually sit in the perfume
        // streets. Kind is separate from brands so "صنّاع" is never blurred.
        $fragguide = ['label' => 'دليل شركات زيوت العطور في مصر', 'url' => 'https://www.fragguide.com/2020/08/fragrance-companies-in-egypt-1.html'];
        $ownerPick = ['label' => 'بترشيح من صاحب الموقع', 'url' => null];

        $shops = [
            ['slug' => 'hamed-perfumes', 'name' => 'حامد للعطور', 'name_en' => 'Hamed', 'area_slug' => 'al-game3-al-ahmar',
                'bio' => "من المحلات اللي دليل شركات الزيوت بذكرها في شارع الجامع الأحمر، ومذكور إنها موزع لبيوت زيوت فرنسية وألمانية.",
                'known_for' => 'تاجر زيوت في شارع الجامع الأحمر.', 'sources' => [$fragguide]],
            ['slug' => 'matwaa-perfumes', 'name' => 'مطاوع للعطور', 'name_en' => 'Matwaa', 'area_slug' => 'al-game3-al-ahmar',
                'bio' => "محل في شارع الجامع الأحمر، والدليل بيذكره كموزع لبيت زيوت فرنسي.",
                'known_for' => 'تاجر زيوت في شارع الجامع الأحمر.', 'sources' => [$fragguide]],
            ['slug' => 'makkah-perfumes', 'name' => 'عطور مكة المكرمة', 'name_en' => 'Makkah Perfumes', 'area_slug' => 'al-game3-al-ahmar',
                'bio' => "من المحلات اللي الدليل بيذكرها في شارع الجامع الأحمر، وبيذكرها كموزع لأكتر من بيت زيوت.",
                'known_for' => 'تاجر زيوت في شارع الجامع الأحمر.', 'sources' => [$fragguide]],
            ['slug' => 'bahbah-perfumes', 'name' => 'عطور بحبح', 'name_en' => 'Bahbah', 'area_slug' => 'al-game3-al-ahmar',
                'bio' => "محل في شارع الجامع الأحمر، والدليل بيذكره كموزع لبيوت زيوت فرنسية وإسبانية.",
                'known_for' => 'تاجر زيوت في شارع الجامع الأحمر.', 'sources' => [$fragguide]],
            ['slug' => 'mawardi-perfumes', 'name' => 'عطور الماوردي', 'name_en' => 'Mawardi', 'area_slug' => 'el-azhar',
                'bio' => "الدليل بيذكر عطور الماوردي في الأزهر كموزع لبيت زيوت فرنسي.",
                'known_for' => 'تاجر زيوت في الأزهر.', 'sources' => [$fragguide]],
            ['slug' => 'elsherkasy', 'name' => 'الشركسي', 'name_en' => null, 'area_slug' => 'al-game3-al-ahmar',
                'bio' => "من المحلات اللي صاحب الموقع ذكرها بنفسه في شارع الجامع الأحمر. لسه مفيش مصدر عام بنقدر نشاور عليه، فالسطر ده بترشيحه هو مش مصدر خارجي.",
                'known_for' => 'تاجر في شارع الجامع الأحمر (بترشيح من صاحب الموقع).', 'sources' => [$ownerPick]],
            ['slug' => 'shahenda', 'name' => 'شاهندة', 'name_en' => null, 'area_slug' => 'al-game3-al-ahmar',
                'bio' => "من المحلات اللي صاحب الموقع ذكرها بنفسه في شارع الجامع الأحمر. لسه مفيش مصدر عام، والسطر ده بترشيحه هو.",
                'known_for' => 'تاجر في شارع الجامع الأحمر (بترشيح من صاحب الموقع).', 'sources' => [$ownerPick]],
            ['slug' => 'arwa', 'name' => 'أروى', 'name_en' => null, 'area_slug' => 'al-game3-al-ahmar',
                'bio' => "من المحلات اللي صاحب الموقع ذكرها بنفسه في شارع الجامع الأحمر. لسه مفيش مصدر عام، والسطر ده بترشيحه هو.",
                'known_for' => 'تاجر في شارع الجامع الأحمر (بترشيح من صاحب الموقع).', 'sources' => [$ownerPick]],
        ];

        foreach ($shops as $shop) {
            $shop['kind'] = 'shop';
            $makers[] = $shop;
        }

        foreach ($makers as $maker) {
            Maker::query()->updateOrCreate(
                ['slug' => $maker['slug']],
                $maker + ['kind' => 'brand', 'is_seeded' => true, 'is_verified' => false],
            );
        }
    }
}
