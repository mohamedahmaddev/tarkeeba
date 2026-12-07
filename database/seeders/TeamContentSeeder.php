<?php

namespace Database\Seeders;

use App\Models\Answer;
use App\Models\Formula;
use App\Models\Question;
use App\Models\Tag;
use App\Models\User;
use App\Services\Slugger;
use App\Services\TagService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Editorial content: questions collected from makers' own reports, answered by
 * the site's team. The accounts are marked as team everywhere their names
 * appear, no votes are cast, and no answer is marked accepted, so nothing here
 * manufactures reputation.
 */
class TeamContentSeeder extends Seeder
{
    public function run(): void
    {
        $slugger = app(Slugger::class);
        $tags = app(TagService::class);

        $team = User::query()->firstOrCreate(
            ['username' => 'tarkeeba-team'],
            [
                'name' => 'فريق تركيبة',
                'email' => 'team@tarkeeba.onrender.com',
                'password' => Hash::make(\Illuminate\Support\Str::random(40)),
                'locale' => 'ar',
                'bio' => 'حساب فريق تحرير تركيبة. بنجاوب على الأسئلة المتكررة من بلاغات الصنّاع، وكل إجابة مبنية على اللي اتجمع من المجتمع مش على رأي شخصي.',
                'avatar_color' => 'copper',
            ]
        );
        $team->forceFill(['is_team' => true, 'email_verified_at' => $team->email_verified_at ?? now()])->save();

        $asker = User::query()->firstOrCreate(
            ['username' => 'community-questions'],
            [
                'name' => 'أسئلة المجتمع',
                'email' => 'questions@tarkeeba.onrender.com',
                'password' => Hash::make(\Illuminate\Support\Str::random(40)),
                'locale' => 'ar',
                'bio' => 'الحساب اللي بينشر الأسئلة المتجمّعة من صنّاع العطور في المجتمع، عشان كل سؤال يبقى له مكان واحد يتجاوب فيه.',
                'avatar_color' => 'ink',
            ]
        );
        $asker->forceFill(['is_team' => true, 'email_verified_at' => $asker->email_verified_at ?? now()])->save();

        $editors = User::query()->firstOrCreate(
            ['username' => 'tarkeeba-editors'],
            [
                'name' => 'Tarkeeba Editors',
                'email' => 'editors@tarkeeba.onrender.com',
                'password' => Hash::make(\Illuminate\Support\Str::random(40)),
                'locale' => 'en',
                'bio' => 'The editorial account of Tarkeeba. Answers here summarise what makers report, with the numbers they used.',
                'avatar_color' => 'sage',
            ]
        );
        $editors->forceFill(['is_team' => true, 'email_verified_at' => $editors->email_verified_at ?? now()])->save();

        // The published list. The site carries exactly these editorial threads,
        // every one built from a report a maker published; anything an older
        // deploy created outside this list is removed so the count stays true.
        $published = [
            'alkhwl-96-wla-99',
            'lyh-alatr-bytla-makr-aw-bybqa-tbqtyn-bad-ywmyn',
            'nsba-alzyt-almnasba-lezaza-20-ml',
            'mda-altatyq-asbwayn-wla-shhryn',
            'zwdt-alzyt-mn-30-l35-gm-walryha-atktmt',
            'ryha-alkhwl-lsh-qwya-bad-asbwayn-aaml-eyh',
            'tbqa-dhnya-ala-algld-walatr-msh-bynshf',
            'alkhwl-almythyly-arkhs-waql-ttayr-ynfa-astkhdmh',
            'nsba-25-wbrdh-alfwhan-dayf',
            'eyh-alnsba-alsh-lkl-nwa-atr-barfan-wedp-wedt',
            'ezaza-50-ml-10-ml-zyt-w40-ml-khwl-alnsba-dy-sh',
            'zywt-algama-alahmr-20-gm-lkl-50-ml-wla-35-40-gm-lkl-100-ml',
            'khwl-maqm-alydyn-998-ynfa-llatr',
            'altatyq-fy-altlaga-sh-wla-ghlt',
            'khwl-190-proof-mmswh-yany-eyh',
            'alzyt-qad-8-saaat-ala-alwrq-wsaaa-wahda-ala-algld-lyh',
            'fqdt-hasa-alshm-bad-kza-tgrba-aaml-eyh',
            'is-96-or-99-ethanol-the-right-base-for-a-spray',
            'why-does-my-spray-turn-cloudy-and-separate-into-layers',
            'how-long-should-a-blend-rest-before-it-is-worth-judging',
            'skin-redness-after-spraying-what-usually-causes-it',
            'what-concentration-should-each-type-actually-be-parfum-edp-edt',
            'should-i-keep-the-bottle-in-the-fridge-while-it-rests',
            'is-hand-sanitiser-alcohol-at-998-usable',
            '200-proof-alcohol-killed-my-projection-why',
            'is-a-14-ratio-safe-with-strong-oils',
            'how-much-real-perfume-is-in-a-ready-made-oil-cut-with-dpg',
            'the-alcohol-smell-is-still-there-after-four-days',
            'the-oil-sticks-to-my-skin-and-never-dries',
            'my-vodka-blend-went-cloudy-and-separated',
        ];

        Question::query()
            ->whereIn('user_id', [$team->id, $asker->id, $editors->id])
            ->whereNotIn('slug', $published)
            ->get()
            ->each(function (Question $question): void {
                $question->delete();
            });

        // One concept, one tag: fold an English plural that opened its own row
        // back into the tag it belongs to.
        $canonical = Tag::query()->where('name', 'موردين')->first();
        $stray = Tag::query()->whereIn('name_en', ['suppliers', 'supplier'])->whereKeyNot($canonical?->id ?? 0)->get();
        foreach ($stray as $duplicate) {
            if ($canonical) {
                foreach ($duplicate->questions as $question) {
                    $question->tags()->syncWithoutDetaching([$canonical->id]);
                }
            }
            $duplicate->questions()->detach();
            $duplicate->delete();
        }

        $tags->refreshCounts();

        // Idempotent: if the team already has questions, there is nothing to do.
        if (Question::query()->whereIn('user_id', [$team->id, $asker->id, $editors->id])->exists()) {
            return;
        }

        $noteAr = "\n\nسؤال متكرر من صنّاع في المجتمع، بنجاوبه هنا مرة واحدة عشان يبقى مرجع بدل ما يتكرر.";
        $noteEn = "\n\nCollected from makers' reports in the community and answered here once, so it stays findable.";

        $threads = [
            [
                'lang' => 'ar',
                'title' => 'الكحول 96% ولا 99%؟',
                'body' => "بسمع إن 99% أنقى وبيمسك الريحة أحسن، وبسمع العكس. إيه الفرق الحقيقي في التعتيق والثبات؟\n\nأنا بستخدم كحول من محل عطارين، ومش عارف أبدأ بأنهي نسبة.". $noteAr,
                'tags' => ['كحول', 'تعتيق', 'مبتدئين'],
                'answers' => [
                    ["96% هو الرقم اللي الناس شغالة بيه، والـ99% بيضر أكتر ما بينفع.\n\nاللي بيتكرر في البلاغات: مع 99% العطر بيبدأ قوي ويختفي في نص ساعة، لأن الكحول بيتطاير قبل ما الريحة تثبت، وفيه بلاغات احمرار في الجلد. مفيش بلاغ واحد إن 99% حسّن الأداء.\n\nكمان الـ99% محتاج تخفيف لـ95% أصلًا، فالأسهل إنك تشتري 96% وتخلص. المسمّى في مصر: Biokim 96%، Pyramid 96%، «كحول عطارين»، Crystal 96%؛ وبره: SDA 40-B أو 190 proof."],
                    ["نقطة مهمة: 96% فيه مية مقطرة أصلًا، فمش محتاج تضيف مية ولا فودكا. أي إضافة مية بتبدأ بيها مشكلة العكارة والطبقات."],
                ],
            ],
            [
                'lang' => 'ar',
                'title' => 'ليه العطر بيطلع معكر أو بيبقى طبقتين بعد يومين؟',
                'body' => "خلطت زيت مع كحول 96%، وبعد يومين لقيت السائل معكر وفيه طبقة فوق. رشّيت كذا مرة ولقيت نفس الحكاية." . $noteAr,
                'tags' => ['كحول', 'أخطاء', 'سبراي'],
                'answers' => [
                    ["العكارة والطبقات ليها سببين بيتكرروا في كل البلاغات تقريبًا: مية داخلة في الخلطة، أو زيت حامل ثابت مش بيذوب في الكحول.\n\nالمية بتيجي من الفودكا، أو كحول 70%، أو مية مقطرة بتضيفها بنفسك. الزيوت الثابتة زي الجوجوبا واللوز والزيتون وجوز الهند المقسم، وأي جليكول زي DPG أو بروبانديول، مش بتدوب في الكحول أصلًا.\n\nالحل: كحول إيثيلي 96%، بدون أي مية، وتشيل أي زيت حامل ثابت. لو الخلطة لسه معكرة، برّدها وفلترها، بس اعرف إن الفلترة مش بتحل زيت مخفوف بـDPG."],
                ],
            ],
            [
                'lang' => 'ar',
                'title' => 'نسبة الزيت المناسبة لإزازة 20 مل؟',
                'body' => "عايز أعمل أول إزازة 20 مل. أحط كام مل زيت؟ وفي ناس بتقول 15% وفي ناس بتقول 30%." . $noteAr,
                'tags' => ['نسب', 'مبتدئين'],
                'answers' => [
                    ["المدى اللي الناس بتشتغل بيه فعلًا: 20–25% للسبري. لإزازة 20 مل ده 4–5 مل زيت.\n\nالمصريين بيميلوا للأعلى (20–30%، و25 و30 بيتكرروا كتير)، والأجانب 15–25%، وقلة بتوصل 30–40%. اللي بيفرق أكتر من النسبة هو الزيت نفسه: لو الزيت وصل مخفف، فالنسبة على الورق مش هي النسبة الحقيقية.\n\nابدأ بـ20% وسجّل النتيجة، وبعدين حرّك من مكان واحد في المرة."],
                    ["متزودش النسبة عشان تزوّد الفوحان. بعد حوالي 25–30% بتبدأ تخسر فوحان، لأن كمية الكحول اللي بتشيل الريحة بتقل."],
                ],
            ],
            [
                'lang' => 'ar',
                'title' => 'الجليسرين كمثبت — ينفع؟',
                'body' => "قريت في كذا مكان إن الجليسرين مثبت طبيعي وبيثبت العطر، وفيه ناس بتقول إنه بيبوّظ. مين الصح؟" . $noteAr,
                'tags' => ['تثبيت', 'أخطاء', 'نسب'],
                'answers' => [
                    ["الجليسرين هو أشهر سبب لشكوى الدهنية واللزوجة. تلات موضوعات مستقلة رجّعت اللزوجة لنفس السبب: جليسرين، أو زيت خروع، أو بروبانديول.\n\nعلى الجلد بيبقى دهني وملزق، وبيتعب الرشاش مع الوقت. اللي جربه وشاله لقى الفرق فورًا.\n\nمفيش داعي لمثبت أصلًا لو الزيت كويس والكحول 96% والتعتيق كفاية."],
                ],
            ],
            [
                'lang' => 'ar',
                'title' => 'مدة التعتيق: أسبوعين ولا شهرين؟',
                'body' => "كل حد بيقول رقم مختلف. في ناس بتبيع بعد 3 أيام، وفي ناس بتقول شهرين. إمتى أعرف إن الخلطة بقت جاهزة؟" . $noteAr,
                'tags' => ['تعتيق', 'نسب'],
                'formula' => 'عود هندي نيش',
                'answers' => [
                    ["الأرضية اللي الناس متجمعة عليها: أسبوعين حد أدنى، وشهر هو الجواب الشائع. العرف المصري 45–60 يوم، والهواة الغربيين الدقيقين بيقولوا شهرين.\n\nوفي بلاغ واحد من السوق المصري التعتيق 3 أيام بس، وده الشاذ وسط كل البلاغات.\n\nقاعدة عملية: جرب الخلطة بعد أسبوعين، وسجّل، وبعد شهر كمان. لو الريحة اتغيرت، لسه بتتعتى. "],
                ],
            ],
            [
                'lang' => 'ar',
                'title' => 'إزاي أعرف إن الزيت اللي اشتريته مخفف، وأحسب نسبتي الحقيقية؟',
                'body' => "اشتريت زيت من محل، وحاسس إنه خفيف. حد قال لي إن المحلات بتبيعه مخفف في DPG. إزاي أحسب نسبة العطر الحقيقية في الإزازة؟" . $noteAr,
                'tags' => ['موردين', 'نسب', 'زيوت'],
                'answers' => [
                    ["لو الزيت وصل مخفف لحد 30% في DPG، فـ20% منه في الكحول = 6% عطر حقيقي بس. ده السبب اللي بيخلي نفس النسبة تطلع تجارب مختلفة تمامًا من مورد لمورد.\n\nاسأل المورد صريح: الزيت خام ولا مخفف؟ وبنسبة كام؟ اللي بيبيعوا خلطات جاهزة غالبًا مش هيعرفوا، وده في حد ذاته إجابة.\n\nالحل العملي: غيّر المورد، وسجّل كل تجربة كدفعة لوحدها بنفس التركيبة، عشان المقارنة تبقى بين دفعات مش بين تركيبات."],
                ],
            ],
            [
                'lang' => 'ar',
                'title' => 'زوّدت الزيت من 30 لـ35 جم والريحة اتكتمت',
                'body' => "كنت بعمل 30 جم في 100 مل والنتيجة كانت حلوة. زودت لـ35 جم عشان تبقى أقوى، وبعد شهر التعتيق الريحة فقدت شخصيتها وبقت أضعف." . $noteAr,
                'tags' => ['نسب', 'أخطاء', 'تعتيق'],
                'formula' => 'تجربة زيوت المحل',
                'answers' => [
                    ["ده مش إحساس، ده نمط متكرر. في حالة مصرية موثقة، الزيادة من 30 لـ35 جم في 100 مل بعد شهر تعتيق خلّت الريحة تفقد شخصيتها.\n\nالسبب إن نسبة الكحول اللي بتشيل الريحة بتقل، فالخلطة بتتكتم بدل ما تقوى. زيادة الزيت مش زيادة أداء.\n\nالحل اللي استخدمه صاحب التجربة: رجّعها 30%، أو خلّي المحل يعيد بناء الدفعة على 30% في إزازة أكبر."],
                ],
            ],
            [
                'lang' => 'ar',
                'title' => 'ريحة الكحول لسه قوية بعد أسبوعين — أعمل إيه؟',
                'body' => "الخلطة عدّت أسبوعين ولسه ريحة الكحول واضحة أول ما أرش. هل محتاج أعيد التعتيق من الأول؟" . $noteAr,
                'tags' => ['كحول', 'تعتيق'],
                'answers' => [
                    ["استنى. ريحة الكحول اتبلغت عند 4 أيام، وعند أسبوعين، وعند خلطات 30% + 70%، والحل الأشهر في كل البلاغات كان الانتظار لحد 2–4 أسابيع.\n\nلو لسه موجودة بعد كده: ضيف نوتات عليا تخفي البداية الكحولية، أو غطيها بـ1% IPM + 1% Ambroxan.\n\nواتأكد إن الكحول كحول عطور صح، مش كحول تنظيف أو 99%."],
                ],
            ],
            [
                'lang' => 'ar',
                'title' => 'طبقة دهنية على الجلد والعطر مش بينشف',
                'body' => "بعد الرش بيفضل لزق ودهني على الجلد ومش بينشف خالص، وبحس إن الريحة بقت تقيلة." . $noteAr,
                'tags' => ['أخطاء', 'جلد', 'نسب'],
                'answers' => [
                    ["ده أشهر فشل متكرر، وسببه دايمًا حاجة من دول: الزيت نفسه فيه DPG أو IPM أو زيت ثابت، أو إن حد حط جليسرين أو زيت خروع أو بروبانديول أو جوجوبا في الخلطة.\n\nاللي عملوه: نزّلوا النسبة من 30% لـ20–25%، شالوا الجليكولات، غيّروا المورد، أو طلبوا زيت غير مخفف. اتنين وصلوا إن مفيش حل مع الزيت ده تحديدًا، والحل كان تغييره."],
                ],
            ],
            [
                'lang' => 'ar',
                'title' => 'بقع على الهدوم بعد الرش',
                'body' => "الخلطة بتسيب بقع على القماش، وبتظهر أكتر مع الخلطات اللي فيها راتنجات. إيه السبب؟" . $noteAr,
                'tags' => ['أخطاء', 'سبراي', 'نسب'],
                'answers' => [
                    ["البقع اتبلغت عند تركيز 30% مع خلطات فيها راتنجات ومثبتات. السبب غالبًا التركيز العالي مع مواد مش ذايبة تمامًا.\n\nالحل: نزّل التركيز، ورش من مسافة 20–25 سم بدل ما تقرب من الهدوم. لو البقع لسه موجودة، شيل الراتنجات أو المثبتات من الخلطة وجرب تاني."],
                ],
            ],
            [
                'lang' => 'ar',
                'title' => 'أضيف مية مقطرة عشان العطر يثبت؟',
                'body' => "فيه فيديوهات بتقول ضيف 5–10% مية مقطرة، وفيه ناس بتقول لأ خالص. أنهي رأي أتبع؟" . $noteAr,
                'tags' => ['كحول', 'أخطاء', 'مبتدئين'],
                'answers' => [
                    ["لأ. اللي عندهم خبرة حقيقية بيقولوا إن 96% فيه مية مقطرة أصلًا والزيادة ملهاش أي فايدة، ومحترف غربي قالها صريح: don't add water, no benefit and potential for detriment.\n\nكل بلاغات «معكر / طبقات / تكتل» سببها مية أو زيت حامل ثابت. الرأي اللي بيرشّح المية جاي من برامج تلفزيون ومعادلات كتب، مش من ناس بتخلط فعلًا."],
                ],
            ],
            [
                'lang' => 'ar',
                'title' => 'الكحول الميثيلي أرخص وأقل تطاير — ينفع أستخدمه؟',
                'body' => "لقيت منشور عربي بيرشّح الكحول الميثيلي كمذيب لأنه رخيص وأقل تطاير من الإيثيلي. ينفع؟" . $noteAr,
                'tags' => ['كحول', 'أخطاء', 'سلامة'],
                'answers' => [
                    ["لأ، وممنوع تمامًا. الميثانول سام، بيتمص من الجلد، وبيضرب العصب البصري.\n\nمفيش أي سبب يستحق المخاطرة دي. الكحول الصح هو إيثيلي 96%، وده المتاح في السوق المصري بأسماء معروفة زي Biokim وPyramid."],
                ],
            ],
            [
                'lang' => 'ar',
                'title' => 'ينفع أحط زيت جوجوبا أو خروع في سبراي كحولي؟',
                'body' => "عايز أضيف شوية زيت جوجوبا عشان العطر يبقى أهدى على الجلد. ينفع في سبراي كحولي؟" . $noteAr,
                'tags' => ['أخطاء', 'زيوت', 'سبراي'],
                'answers' => [
                    ["لأ. الزيوت الحاملة الثابتة زي الجوجوبا واللوز والزيتون وزيت الخروع وجوز الهند المقسم مش بتدوب في الكحول.\n\nالنتيجة: دهون وبقع وطبقات، وبعد فترة رشاش مسدود. نفس الكلام ينطبق على أي جليكول زي DPG أو بروبانديول."],
                ],
            ],
            [
                'lang' => 'ar',
                'title' => 'نسبة 25% وبرضه الفوحان ضعيف',
                'body' => "بستخدم 25% زيت وكحول 96%، وبعد التعتيق الفوحان ضعيف جدًا. المشكلة فين؟" . $noteAr,
                'tags' => ['نسب', 'زيوت', 'كحول'],
                'answers' => [
                    ["التشخيص دايمًا واحد من اتنين: الزيت نفسه، أو الكحول اللي بيطير.\n\nالبلاغات: فوحان ضعيف عند 20% بزيوت رخيصة، وعند 25% بكحول 100% (10 من 12 زيت فشلوا)، وعند 16.7% مع زيت غير مخفف بالظبط.\n\nيعني نسبة الزيت مش هي المتغير الحاكم. جرب زيت تاني من مورد تاني بنفس النسبة، واتأكد إن الكحول 95–96%."],
                ],
            ],
            [
                'lang' => 'ar',
                'title' => 'محتاج أضيف مثبت لزيت جاهز؟',
                'body' => "بشتري زيت جاهز من محل وبيبقى مخفف، وبفكر أضيف مثبت عشان يثبت أكتر. ده صح؟" . $noteAr,
                'tags' => ['تثبيت', 'زيوت', 'نسب'],
                'answers' => [
                    ["المحترفين اللي بيشتغلوا من الصفر بيقولوا إن المثبتات ملهاش لازمة لأنها موجودة في الزيت أصلًا، وإضافة مثبت لزيت جاهز بتغيّر الريحة وممكن تتكتم.\n\nاللي بيبيعوا خلطات زيوت جاهزة بيميلوا لاستخدام المثبت لأنه بيمسك المنتج، بس ده حل تجاري مش حل عطري. لو الزيت كويس والكحول 96% والتعتيق كفاية، مش هتحتاجه."],
                ],
            ],
            [
                'lang' => 'en',
                'title' => 'Is 96% or 99% ethanol the right base for a spray?',
                'body' => "I can buy either. Some people say 99% is purer and holds the scent better, others say the opposite. What do makers actually report?" . $noteEn,
                'tags' => ['alcohol', 'resting', 'beginner'],
                'answers' => [
                    ["96% is the number that works, and 99% causes more harm than good.\n\nWhat makers report with 99%: a strong opening that is gone in half an hour, because the alcohol evaporates before the scent settles, plus skin redness. No report shows 99% improving performance.\n\n99% also has to be diluted to about 95% before use, so buying 96% is the shortcut. In Egypt the familiar names are Biokim 96%, Pyramid 96% and Crystal 96%; elsewhere look for SDA 40-B or 190 proof."],
                ],
            ],
            [
                'lang' => 'en',
                'title' => 'Why does my spray turn cloudy and separate into layers?',
                'body' => "Two days after mixing an oil with 96% alcohol the liquid went cloudy and a layer formed on top. It happened with two different blends." . $noteEn,
                'tags' => ['alcohol', 'mistakes', 'spray'],
                'answers' => [
                    ["Nearly every report of cloudiness or layers comes down to water in the blend, or a fixed carrier oil that cannot dissolve in alcohol.\n\nThe water arrives as vodka, 70% alcohol, or distilled water added on purpose. The carriers are jojoba, almond, olive, fractionated coconut, and any glycol such as DPG or propanediol.\n\nFix: 96% ethanol, nothing added, and no fixed carrier. If it is still cloudy, chill and filter it, but filtering will not rescue an oil that was already cut with DPG."],
                ],
            ],
            [
                'lang' => 'en',
                'title' => 'How long should a blend rest before it is worth judging?',
                'body' => "I see everything from three days to two months. When can I actually judge a blend?" . $noteEn,
                'tags' => ['resting', 'ratio'],
                'formula' => 'عود هندي نيش',
                'answers' => [
                    ["Two weeks is the floor, a month is the common answer, and 45 to 60 days is the Egyptian habit. Careful hobbyists abroad say two months.\n\nThe sellers who ship after three days are the outlier, and they are usually the same people using methyl alcohol and calling it a finish.\n\nPractical approach: smell it at two weeks, write down what you find, then smell it again at a month. If it changed, it is still resting."],
                ],
            ],
            [
                'lang' => 'en',
                'title' => 'Does a fixative help a ready-made oil?',
                'body' => "I buy a ready-made oil that is already diluted, and I am thinking of adding a fixative so it lasts longer." . $noteEn,
                'tags' => ['fixatives', 'oils', 'ratio'],
                'answers' => [
                    ["Makers who blend from scratch say a fixative is unnecessary because the oil already contains what it needs, and professionals say adding a fixative to a finished oil changes the scent and can mute it.\n\nShops selling ready-made blends like fixatives because they hold the product together, but that is a commercial fix, not a perfumery one. With a decent oil, 96% alcohol and enough rest you do not need it."],
                ],
            ],
            [
                'lang' => 'en',
                'title' => 'Skin redness after spraying — what usually causes it?',
                'body' => "My forearm goes red for a while after spraying. The blend is 25% oil in alcohol." . $noteEn,
                'tags' => ['skin', 'alcohol', 'safety'],
                'answers' => [
                    ["The report behind this is 99% alcohol: it evaporates fast and irritates. Dropping to 95 to 96% is what fixed it.\n\nIf you are already on 96%, look at what else is in the bottle: a glycol or a fixed carrier can irritate as well. And spray less, on skin that is not freshly washed."],
                ],
            ],
        ];

        DB::transaction(function () use ($threads, $slugger, $tags, $team, $asker, $editors) {
            $daysAgo = count($threads) + 2;

            foreach ($threads as $index => $thread) {
                $isEnglish = $thread['lang'] === 'en';
                $author = $isEnglish ? $editors : $asker;
                $answerer = $isEnglish ? $editors : $team;

                $created = now()->subDays(max(1, $daysAgo - $index))->setTime(10 + ($index % 8), 15);

                $formula = null;
                if (! empty($thread['formula'])) {
                    $formula = Formula::query()->where('title', 'like', '%'.$thread['formula'].'%')->first();
                }

                $question = Question::create([
                    'user_id' => $author->id,
                    'title' => $thread['title'],
                    'slug' => $slugger->unique($thread['title'], Question::class),
                    'body' => $thread['body'],
                    'formula_id' => $formula?->id,
                    'is_seeded' => false,
                    'last_activity_at' => $created->copy()->addHours(6),
                    'created_at' => $created,
                    'updated_at' => $created,
                ]);

                $question->tags()->sync($tags->resolve($thread['tags'])->pluck('id')->all());

                $count = 0;
                foreach ($thread['answers'] as $offset => $body) {
                    $body = is_array($body) ? implode("\n\n", $body) : $body;
                    Answer::create([
                        'question_id' => $question->id,
                        'user_id' => $answerer->id,
                        'body' => $body,
                        'is_accepted' => false,
                        'is_seeded' => false,
                        'created_at' => $created->copy()->addHours(3 + $offset),
                        'updated_at' => $created->copy()->addHours(3 + $offset),
                    ]);
                    $count++;
                }

                $question->forceFill(['answers_count' => $count])->save();
            }
        });

        $tags->refreshCounts();

        $this->command?->info('Seeded '.count($threads).' team questions with answers.');
    }
}
