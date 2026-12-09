<?php

namespace Database\Seeders;

use App\Models\Question;
use App\Models\Tip;
use Illuminate\Database\Seeder;

/**
 * Short practical tips. Each one is either a point the site already makes on
 * its own pages, or a thread's point in our words with that thread's link.
 */
class TipsSeeder extends Seeder
{
    public function run(): void
    {
        $group = 'مستلزمات وعطور الجامع الاحمر — جروب فيسبوك عام';

        $thread = fn (string $needle) => Question::query()
            ->where('title', 'like', '%'.$needle.'%')
            ->orderBy('id')
            ->first();

        $rows = [
            // السلامة
            ['safety', 'المذيبات المسموحة في العطور نوعين بس: إيثانول 95% أو 96%، وإيزوبروبانول. أي مذيب تالت مش داخل التركيب.', null, null, null],
            ['safety', 'الميثانول (روح النار) سام وبيتمتص من الجلد، ومش مذيب عطور بأي شكل، ومفيش طريقة آمنة لاستخدامه في تركيبة.', null, null, null],
            ['safety', 'الكحول قابل للاشتعال: خزنه بعيد عن النار والشمس، وسيب الكحول والزيوت والتركيزات بعيدة عن متناول الأطفال.', null, null, null],
            ['safety', 'مفيش حاجة تتحط على الجلد غير اللي اتعملت للجلد. التجربة على الورق أو على إزازة صغيرة، وبعدين على الجلد في نقطة صغيرة.', null, null, null],

            // التخزين والتعتيق
            ['storage', 'التعتيق في مكان ضلمة وجاف وبعيد عن الحرارة: النور والحركة بيقصّروا عمر التركيبة.', null, null, null],
            ['storage', 'شهر تعتيق أقل حاجة للأكواد التقيلة، وكل ما تسيبها أطول كل ما الريحة تستقر أكتر.', null, null, null],
            ['storage', 'الإزازة اللي بتتفتح كل يوم بتفقد قوتها، فخلي اللي بتستخدمه في إزازة صغيرة وسيب الأصل مقفول.', null, null, null],

            // المقادير والنسب
            ['ratios', 'الزيت العطري 20% لـ30% من التركيبة والباقي كحول، والنسبة الأعلى مش معناها ثبات أعلى.', null, null, null],
            ['ratios', 'اكتب كل تركيبة بتعملها بالنسبة والتاريخ، وإلا مش هتعرف تعيد اللي طلع حلو ولا تتجنب اللي طلع وحش.', null, null, null],

            // التخفيف
            ['dilution', 'لو الكحول 99%، خففه بمية مقطرة لحد 96% قبل ما تحط الزيت، ومية الصنبور مش بديل.', null, null, null],

            // المسك وحوامله
            ['musk', 'المسك محتاج وقت يتذوب: سيبه في الكحول يومين لثلاثة ورجّه كل يوم بدل ما تسخنه.', null, null, null],
            ['musk', 'لو المسك رسّب في القاع، معناه إنه مش زايب كفاية أو الكحول ضعيف، ومش معناه إن التركيبة بايظة.', null, null, null],

            // الثبات والفوحان
            ['performance', 'لو الفوحان ضعيف، جرّب تنزّل نسبة الزيت شوية: الفوحان بيزيد والثبات بيتحسن مع التعتيق.', null, null, null],
            ['performance', 'العطر بيبان أضعف على اللي لابسه من اللي حواليه، لأن الأنف بيتعود على الريحة، وده مش عيب في التركيبة.', null, null, null],

            // أخطاء شائعة
            ['mistakes', 'التركيز مش هو الثبات: كحول أقوى مش معناه عطر أثبت، و99% مش أحسن من 96%.', null, null, null],
            ['mistakes', 'ريحة الكحول الظاهرة في أول التركيبة مش مشكلة، بتخف مع التعتيق. لو فضلت بعد شهر، فالمشكلة في الكحول نفسه.', null, null, null],
        ];

        $position = 0;

        foreach ($rows as [$topic, $body, $url, $label, $questionNeedle]) {
            $position++;

            Tip::query()->updateOrCreate(
                ['topic' => $topic, 'body' => $body],
                [
                    'source_url' => $url,
                    'source_label' => $label,
                    'question_id' => $questionNeedle ? $thread($questionNeedle)?->id : null,
                    'is_site_knowledge' => $url === null,
                    'position' => $position,
                    'is_published' => true,
                    'is_seeded' => true,
                ]
            );
        }

        // A few tips come straight out of a thread: keep the thread's link so
        // the tip says where it came from.
        // The post link is written here rather than looked up, so the source
        // line is right even on a run that happens before the import.
        $fromThread = [
            ['storage', 'الأكواد اللي بتتعتق شهر بتطلع أحسن من اللي بتتستخدم على طول، وأغلب اللي جربوا اتفقوا على شهر كحد أدنى.', 'استعملهم امتا', 'https://www.facebook.com/groups/658672759525736/posts/1515299997196337/'],
            ['ratios', 'لما الفوحان يبقى ضعيف، نزّل نسبة التشغيل خطوة صغيرة الأول قبل ما تغير الكحول أو الزيوت.', 'نسب تشغيل لابرون', 'https://www.facebook.com/groups/658672759525736/posts/1444404720952532/'],
            ['mistakes', 'الكحول الطبي اللي ريحته ظاهرة بيغلب على العطر في الأول، وسيبه يتعتق مع التركيبة شوية قبل الحكم عليه.', 'جبت كحول طبي', 'https://www.facebook.com/groups/658672759525736/posts/1084257260300615'],
        ];

        foreach ($fromThread as [$topic, $body, $needle, $url]) {
            $position++;
            $question = $thread($needle);

            Tip::query()->updateOrCreate(
                ['topic' => $topic, 'body' => $body],
                [
                    'source_url' => $url,
                    'source_label' => $question?->source_label ?: $group,
                    'question_id' => $question?->id,
                    'is_site_knowledge' => false,
                    'position' => $position,
                    'is_published' => true,
                    'is_seeded' => true,
                ]
            );
        }
    }
}
