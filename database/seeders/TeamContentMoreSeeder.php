<?php

namespace Database\Seeders;

use App\Models\Answer;
use App\Models\Formula;
use App\Models\Question;
use App\Models\User;
use App\Services\Slugger;
use App\Services\TagService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * The second batch of editorial threads: the same rule as the first batch.
 * Real material from makers' reports, team accounts only, no votes, no
 * accepted answers, no ratings.
 */
class TeamContentMoreSeeder extends Seeder
{
    public function run(): void
    {
        $team = User::query()->where('username', 'tarkeeba-team')->first();
        $asker = User::query()->where('username', 'community-questions')->first();
        $editors = User::query()->where('username', 'tarkeeba-editors')->first();

        if (! $team || ! $asker || ! $editors) {
            return;
        }

        $slugger = app(Slugger::class);
        $tags = app(TagService::class);

        $noteAr = "\n\nسؤال متكرر من صنّاع في المجتمع، بنجاوبه هنا مرة واحدة عشان يبقى مرجع بدل ما يتكرر.";
        $noteEn = "\n\nCollected from makers' reports in the community and answered here once, so it stays findable.";

        $threads = [
            ['ar', 'إيه النسبة الصح لكل نوع عطر: بارفان وEDP وEDT؟', 'كل حد بيقول نسبة مختلفة، وعايز أعرف الجدول المتعارف عليه قبل ما أبدأ.', ['نسب', 'مبتدئين'], null, [
                'الجدول اللي بيتكرر في الجروبات والمراجع: بارفان 20–40%، EDP 15–20%، EDT 8–15%، بودي مست 1–3%، والكولونيا 3–5%.'."\n\n".'توزيع الهرم الشائع معاه 30% نوتات عليا، 50% قلب، 20% قاعدة. والكحول 95–96% في كل الحالات، والـEDC هي الوحيدة اللي بتستخدم كحول 70% مع مية.',
            ]],
            ['ar', 'إزازة 50 مل: 10 مل زيت و40 مل كحول — النسبة دي صح؟', 'حسبت 10 مل زيت على 40 مل كحول وطلعوا 20%. عايز أتأكد إني مش قليل.', ['نسب'], null, [
                'دي نسبة 20% وهي جوّه المدى اللي الناس بتشتغل بيه (20–25%). لإزازة 50 مل ده 10–12.5 مل زيت.'."\n\n".'خد بالك من حاجة واحدة: النسبة دي على الزيت اللي في إيدك. لو الزيت نفسه مخفف في DPG، فنسبة العطر الحقيقية أقل من كده بكتير.',
            ]],
            ['ar', 'زيوت الجامع الأحمر: 20 جم لكل 50 مل ولا 35–40 جم لكل 100 مل؟', 'بشتري بالجرام وسمعت رقمين مختلفين، ومش عارف أبدأ بأنهي.', ['نسب', 'زيوت'], 'تجربة زيوت الجامع الاحمر', [
                'الرقمين من نفس الناس: 20 جم لكل 50 مل = 40%، و35–40 جم لكل 100 مل = 35–40%. يعني الرقمين أعلى من المدى الشائع (20–25%).'."\n\n".'صاحب التجربة قال إنه «more than sufficient to get ultimate performance»، وده رأيه مش قاعدة. ابدأ بـ20–25% وسجّل النتيجة قبل ما ترفع.',
            ]],
            ['ar', 'كحول معقم اليدين 99.8% — ينفع للعطر؟', 'عندي كحول تعقيم 99.8% من الصيدلية، هل يصلح كبديل؟', ['كحول', 'أخطاء'], null, [
                'لأ. التجربة الموثقة بيه: بداية قوية وبعدها ثبات من نص ساعة لساعة، والدرس اللي كتبه صاحبه حرفيًا: don\'t use alcohol that\'s over 95%.'."\n\n".'كحول التعقيم ممكن يكون فيه إضافات، والنسبة العالية دي بتطاير قبل ما الريحة تثبت.',
            ]],
            ['ar', 'جربت الفودكا وطلع معكر وطبقات — ليه؟', 'استخدمت فودكا 85% لأنها متاحة، والنتيجة سائل معكر وطبقة فوق.', ['كحول', 'أخطاء'], null, [
                'الفودكا فيها مية كتير. الكلام الموثق: «clear vodka or water remains on top»، والسبب مية، والحل كحول عطور 96%.'."\n\n".'نفس الحكاية مع أي كحول 70%: بيعكر وما بيدي رائحة.',
            ]],
            ['ar', 'زيت جاهز مخفف في DPG: إزاي أحسب النسبة الحقيقية؟', 'بستخدم زيت جاهز من محل، وحاسس إن النتيجة أضعف من المتوقع رغم إني على 30%.', ['نسب', 'زيوت', 'موردين'], 'تجربة زيوت المحل (Blue Talisman، Tygar)', [
                'لو الزيت مخفف لحد 30% في DPG، فـ30% منه في الكحول = 9% عطر حقيقي بس. وفي حالة موثقة تانية: 30% من زيت مخفف ≈ 15% مادة حقيقية.'."\n\n".'يعني الرقم اللي بتكتبه مش هو اللي في الإزازة. اسأل المورد: الزيت خام ولا مخفف، وبنسبة كام.',
            ]],
            ['ar', 'المثبت 5% مع زيت جاهز — بيكتم الريحة؟', 'بضيف 5% مثبت على زيت جاهز عشان يطول، وخايف يكون ده سبب ضعف الريحة.', ['تثبيت', 'زيوت'], null, [
                'المحترفين بيقولوا إضافة مثبت لزيت جاهز بتغيّر الريحة وممكن تتكتم. واللي بيشتغلوا من الصفر بيقولوا إن الزيت فيه اللي يكفيه.'."\n\n".'لو عايز تجرب، جرب على كمية صغيرة وسجل الفرق قبل وبعد، مش على الدفعة كلها.',
            ]],
            ['ar', 'التعتيق في التلاجة — صح ولا غلط؟', 'قريت إن ناس بتحط الإزازة في التلاجة شهرين. ده أحسن من مكان مظلم عادي؟', ['تعتيق'], null, [
                'اللي اتعمل فعلًا: واحد حطها في التلاجة يومين وبعدها شهرين بره، وواحد تاني سابها في التلاجة على طول وقال «longer u leave for its better».'."\n\n".'اللي بيتفق عليه الكل: مكان مظلم وبارد بعيد عن الحرارة والرطوبة. التلاجة مش ضرورية، والرطوبة والتقلبات هي اللي بتضر.',
            ]],
            ['ar', 'كحول 190 proof ممسوح — يعني إيه؟', 'بلاقي ناس بتكتب 190 proof ومش فاهم الفرق بينه وبين 96%.', ['كحول'], null, [
                '190 proof = 95% كحول، و200 proof = 100%. يعني الـ190 قريب من 96% اللي بتشتغل بيه الناس، والـ200 هو اللي بيعمل المشاكل (تطاير سريع وثبات ضعيف).'."\n\n".'عطّار محترف استخدم 190 proof ممسوح مع 15–20% زيت، وقال إن أعلى من كده بيبقى overbearing على الجلد.',
            ]],
            ['ar', 'ليه الـEDT ساعات بيفوح أكتر من الـEDP؟', 'عندي EDT بيفوح أكتر من EDP بنفس الزيت، وده عكس اللي متوقع.', ['نسب', 'كحول'], null, [
                'الفوحان سببه تبخر الكحول مش كمية الزيت. واحد في المجتمع قالها بصراحة: More oil = less alcohol، والفوحان والـsillage جايين من تبخر الكحول.'."\n\n".'عشان كده الـEDT كتير بيفوح أكتر في أول ساعة، والـEDP بيثبت أطول بس أقرب للجلد.',
            ]],
            ['ar', 'زيت خروع وبروبانديول في التركيبة — إزاي أصلحها؟', 'حطيت 20 مل بروبانديول و5 مل زيت خروع في 90 مل، والنتيجة دهنية وملزقة.', ['أخطاء', 'نسب'], null, [
                'ده بالظبط السبب اللي بيتكرر: جليكول (بروبانديول) وزيت خروع مش بيتذوبوا في الكحول، فبيطلع دهون ولزوجة.'."\n\n".'اللي اتعمل في الحالة دي: شيل الجليكول وزيت الخروع من التركيبة، وابدأ من جديد بكحول 96% وزيت بس.',
            ]],
            ['ar', 'ينفع أعمل عطر بدون كحول بزيت جوجوبا كحامل؟', 'عايز عطر زيتي للبشرة الحساسة، هل الجوجوبا حامل مناسب؟', ['زيوت', 'تثبيت'], null, [
                'ينفع، وفيه صنّاع بيعملوه: عطر صندل 17.3% + ورد 3.8% على حامل جوجوبا، والتخفيف جاي من محلول 50% في جوجوبا.'."\n\n".'بس صانع تاني قال إنه بيستخدم صندل أو عود 100% كحامل ومش بيستخدم زيوت ثابتة محايدة لأنها بتقصّر عمر المنتج. الحامل الزيتي بيدهّر أسرع من الكحول.',
            ]],
            ['ar', 'الزيت قعد 8 ساعات على الورق وساعة واحدة على الجلد — ليه؟', 'على ورق الترشيح التركيز قعد يوم كامل، وعلى الجلد اختفى في ساعة. نفس التركيبة، 35%.', ['نسب', 'تعتيق'], null, [
                'ده مش عيب في النسبة. الرد اللي جه من المجتمع: زيادة الزيت مش هتحل المشكلة، أعد التركيب بنوتات قاعدة أقوى.'."\n\n".'واحتمال تاني اتقال بصراحة: فقدان حاسة الشم. واحد كان بيشتغل بنفس التركيبة وشاف إن ريحته اختفت، وبعد راحة أسبوع رجعت.',
            ]],
            ['ar', 'فقدت حاسة الشم بعد كذا تجربة — أعمل إيه؟', 'بقيت مش شامم تركيباتي خالص بعد فترة من التجارب اليومية.', ['سلامة', 'مبتدئين'], null, [
                'اتكرر في موضوعين مستقلين، والحل اللي استخدموه: رش أقل وارتاح شوية.'."\n\n".'قاعدة عملية: متجربش أكتر من تركيبة أو اتنين في اليوم، وشمّ القهوة أو الهوا الطلق بين التجارب.',
            ]],
            ['ar', 'رج الإزازة أثناء التعتيق — لازم؟', 'هل لازم أرجّ الإزازة كل يوم؟', ['تعتيق'], null, [
                'مش شرط، بس واحد من الناس كان بيرجّها أحيانًا خلال 3 أسابيع في مكان بارد ومظلم، والنتيجة كانت قريبة أوي من الزيت غير المخفف.'."\n\n".'اللي بيفرق أكتر: إن الإزازة مقفولة كويس، والكحول بيهرب من أي فتحة، فالتخزين السليم أهم من الرج.',
            ]],
            ['ar', 'الكحول بيهرب من الإزازة — إزاي أخزن؟', 'بحس إن الريحة بتتغير والكمية بتقل مع الوقت.', ['تعتيق', 'سبراي'], null, [
                'الكحول بيهرب من أي فتحة، وده السبب إن التعتيق لازم يكون في إزازة مقفولة كويس قبل التعبئة في الرشاش.'."\n\n".'التخزين: مكان مظلم، بارد، بعيد عن الحرارة والرطوبة، والغطاء محكم.',
            ]],
            ['ar', 'زيوت طبيعية: التعتيق بيطول أكتر؟', 'بستخدم زيوت أساسية طبيعية بس، ومش عارف أستنى قد إيه.', ['تعتيق', 'زيوت'], null, [
                'أيوه. تلات هواة قالوا إن كل ما الزيوت طبيعية أكتر، كل ما التعتيق يطول: أسبوعين على الأقل، وواحد ساب 6 أسابيع مع 10–15% هوا في الإزازة، وواحد بيقيّم بجدية بعد أسبوعين.'."\n\n".'لو تركيبتك كلها طبيعية، ابدأ من شهر مش من أسبوعين.',
            ]],
            ['ar', 'ليه ناس بتقول 14–16% كفاية؟', 'عطّار محترف قال إن عملاءه بيقولوا 14–16% قوي عليهم، وأنا شغال 30%.', ['نسب'], null, [
                'الفرق بين البيت والمحل. العطّار المحترف بيشتغل بزيوت جاهزة ومركّزة، وجرب 15% و20% وقال إن النسبة الأعلى بتخلي الريحة overbearing كتير من المرات.'."\n\n".'الرقم ما بيتقارنش غير مع نفس الزيت ونفس المورد. 14% من زيت مركّز مش زي 14% من زيت مخفف.',
            ]],
            ['ar', 'إزازة 30 مل: 10 مل زيت و20 مل كحول — النسبة كام؟', 'حسبتها بنفسي وعايز أتأكد.', ['نسب'], null, [
                '10 من 30 = 33%. ده فوق المدى الشائع (20–25%)، وفوق كمان اللي خبراء المجتمع بيقولوا إنه بيبقى risky: زيوت مش ذايبة بالكامل، وسبراي دهني مش بيرش كويس.'."\n\n".'لو عايز تبدأ من مكان آمن: 6–7.5 مل زيت في 30 مل.',
            ]],
            ['ar', 'السلفيون والمظهر في التركيبة — إيه ده؟', 'قريت وصفة 2009 فيها 1 مل مثبت و0.5 مل مظهر و2 مل سلفيون لكل 30 مل. أعملها؟', ['أخطاء', 'نسب'], null, [
                'الوصفة دي من منتدى أعمال 2009، وصاحبها كان بيرشّح الكحول الميثيلي كمان، وده سام. يعني مش مرجع تثق فيه.'."\n\n".'ولا حاجة من دول لها لازمة مع كحول 96% وزيت كويس: المثبت بيكتم، والمظهر مش بيضيف، والسلفيون مش مادة عطرية معروفة في التركيبات الموثقة.',
            ]],
            ['ar', 'الكحول 94% ولا 96%؟ فيديو بيقول 95 بالظبط', 'صانعة محتوى بتقول لازم 95% بالظبط، ومش لاقي غير 96%.', ['كحول'], null, [
                '96% هو اللي الناس شغالة بيه، والفرق بينه وبين 95% مش مؤثر في التجارب.'."\n\n".'اللي الصانعة دي قالته صح: ممنوع أي حاجة أقل من كده أو كحول تعقيم. الفكرة إن الرقم لازم يبقى في نطاق 95–96%، مش إنه بالضرورة 95.0.',
            ]],
            ['ar', 'APO ولا Universal؟ الموردين بيختلفوا في التخفيف', 'جربت زيتين من موردين مختلفين وطلعوا مختلفين تمامًا بنفس النسبة.', ['موردين', 'زيوت'], 'تجربة APO، Universal، Perfume Parlour، Precious Pearls', [
                'واحد عمل حوالي 200 تركيبة مع APO وUniversal وPerfume Parlour وPrecious Pearls، وقالها صريح: الموردين بيختلفوا في درجة التخفيف، فبعض الزيوت محتاجة 40% وبعضها 20% كفاية.'."\n\n".'يعني النسبة بتتحدد بالمورد والزيت، مش بجدول ثابت.',
            ]],
            ['ar', 'نسبة 1:4 مع الزيوت القوية', 'سمعت إن 1:4 هي النسبة الآمنة للزيوت القوية.', ['نسب'], null, [
                '1:4 = 20%، ودي نسبة شغالة مع زيوت APO القوية، وواحد استخدمها ووصل لنتيجة قريبة من الزيت غير المخفف، بس الفوحان كان ضعيف.'."\n\n".'افتكر: التخفيف مش بيرفع الفوحان، والزيوت الفاخرة نفسها بتشتغل على 8–15%.',
            ]],
            ['ar', 'الزيوت الضعيفة محتاجة 40%؟', 'عندي زيت ضعيف أوي، هل أرفع النسبة لـ40%؟', ['نسب', 'زيوت'], null, [
                'الناس اللي جربت قالت إن بعض الزيوت الضعيفة «probably need a 40% one»، بس ده استثناء.'."\n\n".'قبل ما ترفع، اتأكد إن الزيت مش مخفف وإن الكحول 96%. لو الزيت نفسه ضعيف، الرفع بيجيب دهون وبقع مش فوحان.',
            ]],
            ['ar', 'ينفع أبيع بعد 3 أيام؟', 'السوق بيبيع بعد 3 أيام، وأنا مستني شهر. مين الصح؟', ['تعتيق', 'مبتدئين'], null, [
                'اللي بيبيعوا بعد 3 أيام هما الشاذة في كل الكلامات، وغالبًا نفس الناس اللي بتستخدم كحول ميثيلي و«مظهر» بدل تعتيق.'."\n\n".'أرضية الناس أسبوعين، والعرف المصري 45–60 يوم. لو هتبيع بدري، العميل هيشم كحول مش عطر.',
            ]],
            ['ar', 'رش أقل — إمتى يكون السبب هو أنا مش التركيبة؟', 'كل تركيباتي بتطلع ضعيفة على جلدي، حتى اللي ناس تانية شمّتها وقالت حلوة.', ['سلامة', 'نسب'], null, [
                'قبل ما تغير التركيبة، جرّب تقلل عدد الرشات وترتاح يومين. فقدان حاسة الشم اتكرر في موضوعين، والحل كان رش أقل وراحة.'."\n\n".'وبعدين جرّب ترش على هدوم أو منديل: لو الريحة موجودة هناك وقوية، المشكلة في أنفك مش في التركيبة.',
            ]],
            ['en', 'What concentration should each type actually be: parfum, EDP, EDT?', 'Everyone quotes a different number and I want the table makers actually use.', ['ratio', 'beginner'], null, [
                'Parfum 20-40%, EDP 15-20%, EDT 8-15%, body mist 1-3%, cologne 3-5%, all on 95-96% alcohol.'."\n\n".'The pyramid split that goes with it is 30% top, 50% heart, 20% base. Cologne is the one that uses 70% alcohol with water.',
            ]],
            ['en', 'Should I keep the bottle in the fridge while it rests?', 'I read that some people leave it in the fridge for two months.', ['resting'], null, [
                'One maker chilled it for two days and then rested it two months outside; another left it in the fridge throughout and said the longer the better.'."\n\n".'What everyone agrees on: dark, cool, away from heat and humidity. The fridge is not required, and temperature swings do more harm than room temperature.',
            ]],
            ['en', 'My oils are all natural — how long should they rest?', 'I only use natural essential oils and have no idea when to judge the blend.', ['resting', 'oils'], null, [
                'Longer than the usual two weeks. Three hobbyists said the more natural the oils, the longer the rest: two weeks at minimum, one left it six weeks with 10-15% air in the bottle, one judged seriously after two weeks.'."\n\n".'If the whole blend is natural, start from a month rather than two weeks.',
            ]],
            ['en', 'Is hand-sanitiser alcohol at 99.8% usable?', 'The only high-strength alcohol I can get locally is hand sanitiser at 99.8%.', ['alcohol', 'mistakes'], null, [
                'No. The documented trial with it gave a strong opening and 30 minutes to an hour of life, and its author wrote the lesson himself: do not use alcohol over 95%.'."\n\n".'Sanitiser can also carry additives, and that strength evaporates before the scent settles.',
            ]],
            ['en', '200 proof alcohol killed my projection — why?', 'Twelve oils at 25% in 200 proof alcohol, and ten of them came out weak.', ['alcohol', 'ratio'], 'تجربة زيوت APO/Universal', [
                'The reports say the same thing: 200 proof (100%) evaporates too fast, so you get a bright opening and nothing after. Ten of twelve oils failed on projection and longevity at 25%.'."\n\n".'The two fixes people used: drop to 95-96% alcohol, and check whether the oils themselves were already diluted.',
            ]],
            ['en', 'Is a 1:4 ratio safe with strong oils?', 'I keep seeing 1:4 quoted as the safe ratio for strong oils.', ['ratio'], null, [
                '1:4 is 20%, and it works with strong oils. One maker using it got a result close to the undiluted oil, with poor projection but good longevity.'."\n\n".'Dilution never raises projection. Fine fragrance itself usually sits at 8-15% concentrate.',
            ]],
            ['en', 'How much real perfume is in a ready-made oil cut with DPG?', 'My oil smells fine but the blend behaves like a weak one at 30%.', ['ratio', 'suppliers'], null, [
                'If the oil is cut to 30% in DPG, then 30% of it in alcohol is about 9% real perfume. A second documented case put 30% of a DPG-cut oil at roughly 15% actual material.'."\n\n".'Ask the supplier whether the oil is neat and at what percentage. If they cannot answer, that is the answer.',
            ]],
            ['en', 'Does a 5% fixative mute a ready-made oil?', 'I add 5% fixative to a ready-made oil and the scent feels flatter than before.', ['fixatives', 'oils'], null, [
                'Makers who blend from scratch say the oil already carries what it needs, and professionals say adding a fixative to a finished oil changes the scent and can mute it.'."\n\n".'Test on 10 ml before you commit a whole batch.',
            ]],
            ['en', 'The alcohol smell is still there after four days', 'Four days in and it smells sharp and alcoholic.', ['alcohol', 'resting'], null, [
                'That is normal at four days. The fixes people report: rest two to four weeks, add top notes, make sure the alcohol is perfume grade at 95-96%, or cover it with 1% IPM and 1% Ambroxan.'."\n\n".'One maker described exactly this at four days and was told to wait, not to reformulate.',
            ]],
            ['en', 'The oil sticks to my skin and never dries', 'Thirty percent oil and the spray leaves a film that stays tacky.', ['mistakes', 'skin'], null, [
                'The oil is carrying DPG or IPM, or something fixed got into the blend. The documented fix: drop from 30% to 20-25%, remove glycols, change supplier, or ask for neat oil.'."\n\n".'Two makers concluded there was no fix for that particular oil and replaced it.',
            ]],
            ['en', 'My vodka blend went cloudy and separated', 'I used 85% vodka because it was what I had, and now there are layers.', ['alcohol', 'mistakes'], null, [
                'Vodka brings water, and water is what clouds a perfume and splits it into layers. The documented note was that clear vodka or water stays on top.'."\n\n".'Use 96% ethanol and add nothing. If it is already split, chilling and filtering will not rescue a water-heavy blend.',
            ]],
            ['en', 'Does 10% versus 20% really change performance?', 'I cannot tell the difference between my 10% and 20% blends.', ['ratio'], null, [
                'An experienced maker put it plainly: taking a fragrance from 10 to 20 percent does very little to its performance. What changes performance is the material and the alcohol.'."\n\n".'Where concentration does show up is on skin feel and staining, and above roughly 30% the spray stops atomising well.',
            ]],
        ];

        $published = config('site.published_threads');

        DB::transaction(function () use ($threads, $slugger, $tags, $team, $asker, $editors, $noteAr, $noteEn, $published) {
            $index = 0;
            foreach ($threads as $thread) {
                [$lang, $title, $body, $tagList, $formulaNeedle, $answers] = $thread;
                $index++;

                if (Question::query()->where('title', $title)->exists()) {
                    continue;
                }

                if (! in_array($slugger->base($title), $published, true)) {
                    continue;
                }

                $isEnglish = $lang === 'en';
                $author = $isEnglish ? $editors : $asker;
                $answerer = $isEnglish ? $editors : $team;
                $created = now()->subDays(max(1, 34 - $index))->setTime(9 + ($index % 9), 20);

                $formula = null;
                if ($formulaNeedle) {
                    $formula = Formula::query()->where('title', 'like', '%'.$formulaNeedle.'%')->first();
                }

                $question = Question::create([
                    'user_id' => $author->id,
                    'title' => $title,
                    'slug' => $slugger->unique($title, Question::class),
                    'body' => $body.($isEnglish ? $noteEn : $noteAr),
                    'formula_id' => $formula?->id,
                    'is_seeded' => false,
                    'last_activity_at' => $created->copy()->addHours(5),
                    'created_at' => $created,
                    'updated_at' => $created,
                ]);

                $question->tags()->sync($tags->resolve($tagList)->pluck('id')->all());

                $count = 0;
                foreach ($answers as $offset => $text) {
                    Answer::create([
                        'question_id' => $question->id,
                        'user_id' => $answerer->id,
                        'body' => $text,
                        'is_accepted' => false,
                        'is_seeded' => false,
                        'created_at' => $created->copy()->addHours(2 + $offset),
                        'updated_at' => $created->copy()->addHours(2 + $offset),
                    ]);
                    $count++;
                }

                $question->forceFill(['answers_count' => $count])->save();
            }
        });

        $tags->refreshCounts();
    }
}
