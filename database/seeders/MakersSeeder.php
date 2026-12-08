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
                'website' => 'https://nspired.com',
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

        foreach ($makers as $maker) {
            Maker::query()->updateOrCreate(
                ['slug' => $maker['slug']],
                $maker + ['kind' => 'brand', 'is_seeded' => true, 'is_verified' => false],
            );
        }
    }
}
