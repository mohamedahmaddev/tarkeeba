<?php

namespace Database\Seeders;

use App\Models\AlcoholType;
use Illuminate\Database\Seeder;

/**
 * The alcohol brands and strengths that actually come up in the community
 * reports, with what makers said about each one. Nothing here is a shop
 * listing; it is what people reported using and what happened.
 */
class AlcoholTypesSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            [
                'slug' => 'biokim-96',
                'name_ar' => 'بيو كيم 96%',
                'name_en' => 'Biokim 96%',
                'strength' => '96%',
                'status' => 'recommended',
                'summary_ar' => 'كحول إيثيلي 96% بيتسمى بالماركة في مصر، ومكتوب عند الصنّاع «بيو كيم» أو «بايو كيم». أشهر اسم بيتكرر في تجاربهم.',
                'summary_en' => 'A 96% ethanol sold under its brand name in Egypt, and the most repeated name in Egyptian makers\' trials.',
                'report_ar' => 'صانع بيفتح براند استخدمه مع 20–25% زيت وتعتيق شهر وقال «باخد منه نتيجة عظيمة»، وبيأكد إن الـ96% فيه مية مقطرة أصلًا فمش محتاج تضيف مية ولا مذيبات.',
                'report_en' => 'A maker opening a brand used it at 20-25% oil with a month of rest and reported a great result, noting that 96% already contains distilled water so nothing needs adding.',
                'source_note' => 'r/EgyFragrance',
                'position' => 1,
            ],
            [
                'slug' => 'pyramid-96',
                'name_ar' => 'بيراميدز 96%',
                'name_en' => 'Pyramid 96%',
                'strength' => '96%',
                'status' => 'recommended',
                'summary_ar' => 'كحول إيثيلي 96% بماركة تانية معروفة في مصر، بيتستخدم في تركيب إزازات 100 مل.',
                'summary_en' => 'Another 96% ethanol brand known in Egypt, used for filling 100 ml bottles.',
                'report_ar' => 'صانع بيركّب إزازات 100 مل استخدمه مع تعتيق شهر في مكان مظلم بعيد عن الحرارة والرطوبة، وقال إن 99% «مش بيخليها فواحة أكتر» و«بيسبب احمرار بالجلد» وسماه «غلطة المبتدئين الشهيرة».',
                'report_en' => 'A maker filling 100 ml bottles used it with a month of rest somewhere dark, away from heat and humidity, and said 99% does not make a blend project more and does cause skin redness.',
                'source_note' => 'r/EgyFragrance',
                'position' => 2,
            ],
            [
                'slug' => 'attar-alcohol-96',
                'name_ar' => 'كحول عطارين 96%',
                'name_en' => 'Perfumers\' alcohol 96%',
                'strength' => '96%',
                'status' => 'recommended',
                'summary_ar' => 'الاسم الدارج في محلات العطارة المصرية لكحول إيثيلي 96%، وبيتباع باللتر.',
                'summary_en' => 'The everyday name in Egyptian perfumers\' shops for 96% ethanol, sold by the litre.',
                'report_ar' => 'بيتكرر في التجارب المصرية جنب أسماء الماركات، ومصنّف عند الناس كـ«الكحول الشغال» اللي بيتعاملوا بيه افتراضيًا.',
                'report_en' => 'It appears in Egyptian trials alongside the brand names, and makers treat it as the default working alcohol.',
                'source_note' => 'r/EgyFragrance',
                'position' => 3,
            ],
            [
                'slug' => 'crystal-96',
                'name_ar' => 'كريستال 96%',
                'name_en' => 'Crystal 96%',
                'strength' => '96%',
                'status' => 'works',
                'summary_ar' => 'ماركة كحول 96% تالتة بيتكلم عنها الصنّاع في مصر، وبتتكتب «كريستال 96%» أو «Crystal 96%».',
                'summary_en' => 'A third 96% brand Egyptian makers mention by name.',
                'report_ar' => 'اتستخدم مع زيوت Molhausen بتركيز 30%، وصاحب التجربة اشتكى من ريحة كحول قوية وإن التركيز مش قوي، والردود في الموضوع رجّعت السبب للزيت الجاهز نفسه مش للكحول.',
                'report_en' => 'Used with Molhausen oils at 30%; the maker complained of a strong alcohol smell and weak concentration, and the replies in that thread put the cause on the ready-made oil rather than the alcohol.',
                'source_note' => 'Basenotes',
                'position' => 4,
            ],
            [
                'slug' => 'ethanol-95',
                'name_ar' => 'إيثانول 95%',
                'name_en' => 'Ethanol 95%',
                'strength' => '95%',
                'status' => 'works',
                'summary_ar' => 'إيثانول 95%، وبيترشح عند ناس بتقول إن الرقم لازم يبقى 95 بالظبط.',
                'summary_en' => 'Ethanol at 95%, recommended by makers who insist the number has to be exactly 95.',
                'report_ar' => 'صانعة محتوى DIY بتقول «you can\'t use anything that\'s 94, 96... no rubbing alcohol»، وبتعتق أسبوعين بعد إضافة الكحول. اللي بيتفق عليه المجتمع إن النطاق 95–96% كله شغال.',
                'report_en' => 'A DIY creator says not to use 94 or 96 and never rubbing alcohol, and rests two weeks after adding alcohol. The community\'s consensus is that the whole 95-96% range works.',
                'source_note' => 'YouTube (DIY tutorial)',
                'position' => 5,
            ],
            [
                'slug' => 'medical-96',
                'name_ar' => 'كحول طبي 96%',
                'name_en' => 'Medical ethanol 96%',
                'strength' => '96%',
                'status' => 'works',
                'summary_ar' => 'الكحول الطبي 96% اللي بيتباع في الصيدليات.',
                'summary_en' => 'The 96% medical ethanol sold in pharmacies.',
                'report_ar' => 'صانع مصري قال: 50 مل = 10 مل زيت + 40 مل كحول طبي أو كحول عطارين، وتعتيق 45–60 يوم، و«هتاخد أفضل جودة من العطر».',
                'report_en' => 'An Egyptian maker\'s working recipe: 50 ml = 10 ml oil plus 40 ml medical or perfumers\' alcohol, rested 45-60 days, which he says gives the best quality.',
                'source_note' => 'r/EgyFragrance',
                'position' => 6,
            ],
            [
                'slug' => 'sda-40b',
                'name_ar' => 'SDA 40-B / 190 proof',
                'name_en' => 'SDA 40-B / 190 proof',
                'strength' => '95%',
                'status' => 'recommended',
                'summary_ar' => 'الاسم الصناعي الغربي للكحول المخصص للعطور: 190 proof يعني 95%.',
                'summary_en' => 'The Western trade name for perfume-grade alcohol: 190 proof means 95%.',
                'report_ar' => 'هواة غربيين بيستخدموه مع زيوت رول أون بتركيز 30–40%، وعطّار محترف استخدم 190 proof ممسوح مع 15–20% زيت وقال إن أعلى من كده بيبقى overbearing على الجلد.',
                'report_en' => 'Western hobbyists use it with roll-on oils at 30-40%, and a professional perfumer used stripped 190 proof at 15-20% oil, saying anything higher becomes overbearing on skin.',
                'source_note' => 'r/DIYfragrance, Basenotes',
                'position' => 7,
            ],
            [
                'slug' => 'everclear-95',
                'name_ar' => 'Everclear 95%',
                'name_en' => 'Everclear 95%',
                'strength' => '95%',
                'status' => 'works',
                'summary_ar' => 'كحول شرب أمريكي 95%، بيستخدمه هواة لما مفيش كحول عطور.',
                'summary_en' => 'A 95% American drinking spirit that hobbyists use when perfume alcohol is not available.',
                'report_ar' => 'اتستخدم بنسبة 1:4 مع عطر أصلي (20%)، والردود من صانع محترف قالت إن 20% «a reasonable estimate for a good number».',
                'report_en' => 'Used at 1:4 with a real attar (20% concentrate), and a professional in the thread called 20% a reasonable estimate for a good number.',
                'source_note' => 'Basenotes',
                'position' => 8,
            ],
            [
                'slug' => 'ethanol-99',
                'name_ar' => 'كحول 99% / 200 proof / 100%',
                'name_en' => '99% / 200 proof / 100% alcohol',
                'strength' => '99–100%',
                'status' => 'avoid',
                'summary_ar' => 'الكحول الأعلى تركيزًا، وبيتباع على إنه «أنقى»، بس الكلامات كلها ضده.',
                'summary_en' => 'The strongest grade, sold as the purest, and every report about it is negative.',
                'report_ar' => 'الكلامات: بداية قوية واختفاء في نص ساعة، ثبات ضعيف، احمرار في الجلد، و10 من 12 زيت فشلوا في الفوحان والثبات عند 25% زيت مع 200 proof. كحول تعقيم 99.8% أعطى ثبات من نص ساعة لساعة. الدرس اللي كتبه أصحاب التجارب: متستخدمش كحول فوق 95%.',
                'report_en' => 'The reports: a strong opening gone in half an hour, weak longevity, skin redness, and ten of twelve oils failing on projection and longevity at 25% in 200 proof. Hand sanitiser at 99.8% gave 30 to 60 minutes. The lesson their authors wrote: do not use alcohol above 95%.',
                'source_note' => 'r/EgyFragrance, r/fragranceclones, r/PerfumeOils',
                'position' => 9,
            ],
            [
                'slug' => 'alcohol-70',
                'name_ar' => 'كحول 70% وكحول تعقيم',
                'name_en' => '70% alcohol and sanitiser',
                'strength' => '70%',
                'status' => 'avoid',
                'summary_ar' => 'كحول التعقيم 70%، وأي كحول فيه مية بنسبة عالية.',
                'summary_en' => '70% sanitising alcohol, and any alcohol carrying a lot of water.',
                'report_ar' => '«بيعكر البرفيوم ولا يعطي الرائحة»، والسبب إن باقي العبوة مية، والمية هي سبب العكارة والطبقات في كل الكلامات.',
                'report_en' => 'It clouds the perfume and gives no scent, because the rest of the bottle is water, and water is behind every cloudiness and layering report.',
                'source_note' => 'Egyptian TV segment, Basenotes',
                'position' => 10,
            ],
            [
                'slug' => 'vodka',
                'name_ar' => 'فودكا',
                'name_en' => 'Vodka',
                'strength' => '35–50% (85 proof used)',
                'status' => 'avoid',
                'summary_ar' => 'الفودكا بتتستخدم كحل سريع، والنتيجة معروفة.',
                'summary_en' => 'Vodka gets used as a shortcut, and the result is predictable.',
                'report_ar' => 'تركيبة بفودكا 85% طلعت معكرة وبطبقات، والتقرير الحرفي: «clear vodka or water remains on top». الحل: كحول عطور 96%.',
                'report_en' => 'A blend on 85% vodka came out cloudy and split, with the documented note that clear vodka or water stays on top. The fix is 96% perfume alcohol.',
                'source_note' => 'Basenotes',
                'position' => 11,
            ],
            [
                'slug' => 'methanol',
                'name_ar' => 'كحول ميثيلي (ميثانول / روح نار)',
                'name_en' => 'Methyl alcohol (methanol)',
                'strength' => '—',
                'status' => 'forbidden',
                'summary_ar' => 'مذيب رخيص رشّحه منشور عربي واحد على إنه «أفضل» لأنه أقل تطايرًا. ممنوع تمامًا.',
                'summary_en' => 'A cheap solvent that one Arabic post recommended as better because it evaporates less. It is off limits.',
                'report_ar' => 'الميثانول سام، بيتمص من الجلد، وبيضرب العصب البصري. مفيش أي مكسب يستحق المخاطرة دي، والبديل موجود: إيثيلي 96%.',
                'report_en' => 'Methanol is poisonous, absorbs through the skin and damages the optic nerve. No gain is worth that risk, and the alternative is ordinary 96% ethanol.',
                'source_note' => '2009 Arabic business forum post, countered by the never-do-this list',
                'position' => 12,
            ],
        ];

        foreach ($rows as $row) {
            AlcoholType::query()->updateOrCreate(['slug' => $row['slug']], $row);
        }
    }
}
