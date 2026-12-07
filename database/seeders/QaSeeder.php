<?php

namespace Database\Seeders;

use App\Models\Answer;
use App\Models\Question;
use App\Models\User;
use App\Services\Slugger;
use App\Services\TagService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Sample questions and answers, clearly marked as samples: no votes, no fake
 * reputation. They show the shape of a Q&A thread, nothing more.
 */
class QaSeeder extends Seeder
{
    public function run(): void
    {
        if (Question::query()->exists()) {
            return;
        }

        app(\App\Services\BadgeService::class)->ensureDefinitions();

        $slugger = app(Slugger::class);
        $tags = app(TagService::class);

        $authors = User::query()->where('is_seeded', true)->orderBy('id')->take(4)->get();
        if ($authors->count() < 2) {
            return;
        }

        $threads = [
            [
                'title' => 'إزاي أثبت نسبة العنبر في خلطة مسك من غير ما يطغى؟',
                'body' => "بجرب خلطة مسك أبيض وعنبر، وكل مرة العنبر بياخد البصمة كلها. جربت ٣:١ مسك:عنبر وبرضه طاغي بعد التعتيق.\n\nنسبة الزيت عندي ٢٠٪ في كحول ٩٦٪، والتعتيق ٢١ يوم. هل المشكلة في النسبة نفسها ولا في مدة التعتيق؟",
                'tags' => ['مسك', 'عنبر', 'نسب'],
                'answers' => [
                    [
                        'body' => "العنبر من المواد اللي بتتقّل مع الوقت، فالمشكلة عندك في التعتيق مش في النسبة.\n\nجرّب ٤:١ وخلي التعتيق ١٠ أيام بس، وبعدين قيّم. لو لسه طاغي، نزّل نسبة الزيت الكلية لـ ١٥٪، لأن الكحول العالي بيطلّع النوتات التقيلة أسرع.",
                        'accepted' => true,
                    ],
                    [
                        'body' => "كمان جرّب تحط العنبر في كحول لوحده أسبوع قبل الخلط (pre-dilution). بيساعد إنه يتوزّع من غير ما ياخد الصدارة.",
                        'accepted' => false,
                    ],
                ],
            ],
            [
                'title' => 'الكحول ٩٦٪ ولا ٩٩٪ للتعتيق الطويل؟',
                'body' => "بسمع إن ٩٩٪ بيحفظ أحسن، وبسمع العكس كمان. اللي عنده تجربة سنة كاملة مع الاتنين يقولنا إيه الفرق الحقيقي في الرايحة والثبات.",
                'tags' => ['كحول', 'تعتيق'],
                'answers' => [
                    [
                        'body' => "٩٦٪ هو الآمن للاستخدام على الجلد، والفرق في الثبات بسيط جداً مقارنة بالفرق في الراحة.\n\n٩٩٪ بيحفظ الزيوت أطول لو هتخزّن سنين، بس بيجفّف البشرة أكتر وبيطلّع النوتات العليا أسرع في أول دقايق.",
                        'accepted' => true,
                    ],
                ],
            ],
            [
                'title' => 'Same formula, two suppliers: how do you record the difference?',
                'body' => "I buy the same oud oil from two houses and they behave differently: one is darker and thicker. Right now I keep two notebooks and it is a mess.\n\nHow do you record the same formula with two supplier versions so a later comparison is honest?",
                'tags' => ['supplier', 'oud', 'records'],
                'answers' => [
                    [
                        'body' => "Keep one formula and make a batch per supplier version. Each batch carries its own components, its own rest days and its own ratings, so the comparison stays between batches and never between two different formulas.\n\nThat is exactly what a batch is for: same recipe, different run.",
                        'accepted' => false,
                    ],
                ],
            ],
            [
                'title' => 'زيت العود الهندي بيسمر لون السائل بعد شهرين، ده طبيعي؟',
                'body' => "السائل كان لونه فاتح وأول ما عدّى شهرين بقى غامق بشكل واضح، والريحة مفيش فيها أي تغيير غريب. حد شاف نفس الحكاية؟",
                'tags' => ['عود', 'تعتيق'],
                'answers' => [],
            ],
        ];

        DB::transaction(function () use ($threads, $authors, $slugger, $tags) {
            foreach ($threads as $index => $thread) {
                $author = $authors[$index % $authors->count()];

                $question = Question::create([
                    'user_id' => $author->id,
                    'title' => $thread['title'],
                    'slug' => $slugger->unique($thread['title'], Question::class),
                    'body' => $thread['body'],
                    'is_seeded' => true,
                    'last_activity_at' => now()->subDays(4 - $index),
                    'created_at' => now()->subDays(6 - $index),
                    'updated_at' => now()->subDays(4 - $index),
                ]);

                $question->tags()->sync($tags->resolve($thread['tags'])->pluck('id')->all());

                $answerCount = 0;
                foreach ($thread['answers'] as $offset => $answer) {
                    $answerer = $authors[($index + $offset + 1) % $authors->count()];

                    $row = Answer::create([
                        'question_id' => $question->id,
                        'user_id' => $answerer->id,
                        'body' => $answer['body'],
                        'is_accepted' => $answer['accepted'],
                        'is_seeded' => true,
                        'created_at' => now()->subDays(4 - $index)->addHours($offset + 1),
                        'updated_at' => now()->subDays(4 - $index)->addHours($offset + 1),
                    ]);

                    if ($answer['accepted']) {
                        $question->forceFill(['accepted_answer_id' => $row->id])->save();
                    }

                    $answerCount++;
                }

                $question->forceFill(['answers_count' => $answerCount])->save();
            }
        });

        $tags->refreshCounts();
    }
}
