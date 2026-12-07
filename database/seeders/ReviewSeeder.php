<?php

namespace Database\Seeders;

use App\Models\Formula;
use App\Models\Oil;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ReviewSeeder extends Seeder
{
    public function run(): void
    {
        $oilReviews = [
            ['indian-oud', 'yasmin_attar', 5, 'أقوى عود جربته', 'دخاني وحلو، وثباته على القماش أكثر من 24 ساعة. لازم تعتيق طويل.'],
            ['indian-oud', 'hatem_awad', 4, 'ممتاز بس غالي', 'الجودة عالية جداً، لكن السعر بقى صعب.'],
            ['cambodian-oud', 'omar_farouk', 5, 'Softer than Hindi', 'Much easier to work with if you are building a rose accord.'],
            ['white-musk', 'salma_alshami', 5, 'مسك نظيف', 'أفضل مسك أبيض استخدمته في الخلطات اليومية.'],
            ['white-musk', 'nour_alhuda', 4, 'ثابت', 'ثباته جيد في الكحول 70%، وبيخف في الكحول 96%.'],
            ['taif-rose', 'yasmin_attar', 5, 'ورد طائفي أصلي', 'الفرق بينه وبين الدمشقي واضح في النعومة.'],
            ['bourbon-vanilla', 'lina_haddad', 4, 'Strong, use less', '16% is already a lot. Half of what you think you need.'],
            ['bergamot', 'nour_alhuda', 4, 'منعش', 'يتبخر بسرعة، فمحتاج قاعدة مسك معاه.'],
            ['patchouli', 'karim_masoud', 5, 'يتحسن مع الوقت', 'باتشولي خام، بعد سنة بقى حلو جداً.'],
            ['leather-base', 'hatem_awad', 3, 'قوي جداً', '6% كفاية، أي زيادة بتخنق الخلطة.'],
            ['saffron', 'salma_alshami', 5, 'زعفران مركّز', 'كمية صغيرة تعمل فرق كبير مع الورد.'],
            ['omani-bakhoor', 'ahmed_sabri', 4, 'دخاني أصيل', 'رائحة البيت العماني بالظبط، لكنه تقيل للنهار.'],
        ];

        foreach ($oilReviews as [$oilSlug, $username, $rating, $title, $body]) {
            $this->save('oil', Oil::query()->where('slug', $oilSlug)->first(), $username, $rating, $title, $body);
        }

        $offerReviews = [
            ['indian-oud', 'abdul-samad-al-qurashi', 'yasmin_attar', 5, 'أفضل دهن عود جربته', 'دهن عود هندي أصلي، ريحته تفتح بعد 10 دقايق وتبقى أفخم.'],
            ['indian-oud', 'arabian-oud', 'hatem_awad', 4, 'قوي بس سعره عالي', 'الجودة ممتازة، لكن الفرق مع القرشي مش يستاهل الفرق في السعر.'],
            ['indian-oud', 'damascene-oud-house', 'ahmed_sabri', 3, 'معتّق لكن مش زي الوصف', 'ريحته حلوة لكن أخف من المتوقع لحجم 10 مل.'],
            ['cambodian-oud', 'arabian-oud', 'omar_farouk', 5, 'Worth it', 'Clean Cambodi profile, no barnyard notes.'],
            ['cambodian-oud', 'ajmal', 'yasmin_attar', 3, 'متوسط', 'أقل عمقاً من العربي، ومناسب للمبتدئين.'],
            ['white-musk', 'swiss-arabian', 'salma_alshami', 5, 'مسك سعره ممتاز', '65 درهم على 12 مل، قيمة عالية.'],
            ['white-musk', 'zohour-al-ghaba', 'nour_alhuda', 4, 'مركّز فعلاً', 'محتاج تخفيف، لكنه ثابت.'],
            ['bourbon-vanilla', 'firmenich', 'lina_haddad', 4, 'Very consistent', 'Batch to batch it is the same, which matters for formulas.'],
            ['bourbon-vanilla', 'attaret-el-nil', 'ahmed_sabri', 3, 'ريحته حلوة لكن خفيف', 'الفرق بينه وبين فيرمينيش واضح في العمق.'],
            ['taif-rose', 'abdul-samad-al-qurashi', 'salma_alshami', 5, 'ورد يستاهل', 'أغلى ورد جربته وأحلاه.'],
            ['omani-bakhoor', 'damascene-oud-house', 'hatem_awad', 4, 'بخور أصيل', 'دخاني حلو، مناسب للسهرات.'],
        ];

        foreach ($offerReviews as [$oilSlug, $houseSlug, $username, $rating, $title, $body]) {
            $oil = Oil::query()->where('slug', $oilSlug)->first();
            $offer = $oil?->offers()->whereHas('house', fn ($q) => $q->where('slug', $houseSlug))->first();
            $this->save('offer', $offer, $username, $rating, $title, $body);
        }

        $formulaReviews = [
            ['عود هندي نيش — تعتيق 45 يوم', 'karim_masoud', 5, 'أفضل تركيبة عود على المنصة', 'النسب مدروسة، والتعتيق 45 يوم فعلاً بيفرق.'],
            ['عود هندي نيش — تعتيق 45 يوم', 'omar_farouk', 4, 'Great starting point', 'I dropped the tonka to 1% and it was cleaner for me.'],
            ['مسك أبيض وورد طائفي — بلندنج ناعم', 'yasmin_attar', 5, 'توازن جميل', 'الورد مش طاغي، والمسك شايله.'],
            ['مسك أبيض وورد طائفي — بلندنج ناعم', 'nour_alhuda', 4, 'ناجحة', 'جربتها بكحول 70% وطلعت أخف وأنسب للصيف.'],
            ['عنبر شرقي مع DPG — ثبات 12 ساعة', 'hatem_awad', 5, 'DPG 4% رقم صح', 'جربت 6% وطلع فيلم دهني زي ما قلت.'],
            ['ميكس صيفي: برغموت وليمون', 'salma_alshami', 4, 'منعشة', 'ثباتها قصير لكن ده طبيعي للحمضيات.'],
            ['فانيليا وتونكا — جورماند شتوي', 'ahmed_sabri', 5, 'شتوية بمعنى الكلمة', 'حلوة من غير ما تبقى مخبز.'],
            ['مسك الطهارة — سبراي خفيف 15%', 'salma_alshami', 4, 'بسيطة وناجحة', 'أفضل من خلطات كتير معقدة.'],
            ['زعفران وورد للعرايس', 'lina_haddad', 5, 'Elegant', 'The saffron is loud at first, then it settles into the rose.'],
            ['خلطة عود وبخور للرجال', 'karim_masoud', 4, 'قوية', 'محتاجة تعتيق فعلاً، أول أسبوع كانت حادة.'],
            ['تجربة فاشلة: ياسمين مع كاكاو', 'yasmin_attar', 4, 'شكراً إنك نشرتها', 'تجربة فاشلة مفيدة أكتر من عشر تجارب ناجحة.'],
            ['ورد دمشقي + نيرولي — للنهار', 'nour_alhuda', 4, 'خفيفة وجميلة', 'ثباتها 6 ساعات عندي زي ما قالت.'],
            ['صندل وأرز — قاعدة خشبية للبلندنج', 'hatem_awad', 5, 'قاعدة عملية', 'استخدمتها مع الياسمين وطلعت ممتازة.'],
            ['Oud Rose Accord', 'yasmin_attar', 5, 'Clean oud rose', 'The 17/5 ratio works, I tested it twice.'],
        ];

        foreach ($formulaReviews as [$title, $username, $rating, $reviewTitle, $body]) {
            $formula = Formula::query()->where('title', $title)->first();
            $this->save('formula', $formula, $username, $rating, $reviewTitle, $body);
        }
    }

    private function save(string $type, mixed $target, string $username, int $rating, string $title, string $body): void
    {
        $user = User::query()->where('username', $username)->first();

        if (! $target || ! $user) {
            return;
        }

        if (($target->author_id ?? null) === $user->id) {
            return;
        }

        Review::query()->firstOrCreate(
            [
                'user_id' => $user->id,
                'reviewable_type' => $type,
                'reviewable_id' => $target->getKey(),
            ],
            [
                'rating' => $rating,
                'title' => $title,
                'body' => Str::limit($body, 1900),
                'status' => Review::STATUS_PUBLISHED,
            ],
        );
    }
}
