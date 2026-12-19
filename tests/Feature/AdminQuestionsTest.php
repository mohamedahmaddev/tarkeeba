<?php

namespace Tests\Feature;

use App\Import\Qa\AdminPasteParser;
use App\Models\Answer;
use App\Models\Question;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The panel adds questions and answers without a deploy. It writes through the
 * same run as `qa:import`, so what a person types here carries the source line,
 * the licence and the team account the corpus carries.
 */
class AdminQuestionsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['username' => 'admin_'.str()->random(6), 'is_admin' => true]);
    }

    private function member(): User
    {
        return User::factory()->create(['username' => 'member_'.str()->random(6)]);
    }

    public function test_the_panel_lists_questions_and_opens_the_form(): void
    {
        $question = Question::query()->create([
            'user_id' => $this->member()->id,
            'title' => 'سؤال موجود عن نسب التشغيل',
            'slug' => 'swal-mwjwd-'.str()->random(5),
            'body' => 'سؤال موجود عن نسب التشغيل والكحول.',
            'status' => 'published',
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.questions.index'))
            ->assertOk()
            ->assertSee($question->title);

        $this->actingAs($this->admin())
            ->get(route('admin.questions.create'))
            ->assertOk()
            ->assertSee(__('site.admin.question_title'));
    }

    public function test_an_admin_adds_a_question_with_its_answers(): void
    {
        $response = $this->actingAs($this->admin())->post(route('admin.questions.store'), [
            'title' => 'سؤال جديد من اللوحة عن التعتيق',
            'body' => 'سؤال جديد من اللوحة عن التعتيق ومدته.',
            'answers' => "- الإجابة الأولى من اللوحة\n- الإجابة التانية من اللوحة",
            'tags' => 'تعتيق, تخزين',
            'licence' => 'all-rights-reserved',
            'wording' => 'paraphrase',
        ]);

        $response->assertRedirect(route('admin.questions.index'));

        $question = Question::query()->firstOrFail();

        $this->assertSame('سؤال جديد من اللوحة عن التعتيق', $question->title);
        $this->assertSame('published', $question->status);
        $this->assertSame(2, $question->answers()->count());
        $this->assertSame(2, $question->answers_count);
        $this->assertSame('فريق تركيبة', $question->source_label);
        $this->assertStringStartsWith('https://tarkeeba.alwaysdata.net/questions/', (string) $question->source_url);
        $this->assertSame(['تعتيق', 'تخزين'], $question->tags()->pluck('name')->all());
    }

    public function test_a_question_with_a_link_keeps_that_link_as_its_source(): void
    {
        $this->actingAs($this->admin())->post(route('admin.questions.store'), [
            'title' => 'سؤال منقول من مصدر عام عن الكحول',
            'body' => 'سؤال منقول من مصدر عام عن الكحول وأنواعه.',
            'answers' => '- إجابة منقولة بكلمات الموقع عن الكحول',
            'licence' => 'all-rights-reserved',
            'wording' => 'paraphrase',
            'source_url' => 'https://example.com/alcohol',
            'source_label' => 'مصدر عام',
        ])->assertRedirect(route('admin.questions.index'));

        $question = Question::query()->firstOrFail();

        $this->assertSame('https://example.com/alcohol', $question->source_url);
        $this->assertSame('مصدر عام', $question->source_label);
    }

    public function test_a_second_question_from_one_link_does_not_take_over_the_first(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.questions.store'), [
            'title' => 'أول سؤال من مقال واحد عن الكحول',
            'body' => 'أول سؤال من مقال واحد عن الكحول وأنواعه.',
            'answers' => '- إجابة أول سؤال من المقال',
            'licence' => 'all-rights-reserved',
            'wording' => 'paraphrase',
            'source_url' => 'https://example.com/one-article',
        ])->assertRedirect(route('admin.questions.index'));

        $this->actingAs($admin)->post(route('admin.questions.store'), [
            'title' => 'تانى سؤال من نفس المقال عن التعتيق',
            'body' => 'تانى سؤال من نفس المقال عن التعتيق ومدته.',
            'answers' => '- إجابة تانى سؤال من المقال',
            'licence' => 'all-rights-reserved',
            'wording' => 'paraphrase',
            'source_url' => 'https://example.com/one-article',
        ])->assertRedirect(route('admin.questions.index'));

        $this->assertSame(2, Question::query()->count());

        $first = Question::query()->where('title', 'أول سؤال من مقال واحد عن الكحول')->firstOrFail();
        $second = Question::query()->where('title', 'تانى سؤال من نفس المقال عن التعتيق')->firstOrFail();

        $this->assertSame(['إجابة أول سؤال من المقال'], $first->answers()->pluck('body')->all());
        $this->assertSame(['إجابة تانى سؤال من المقال'], $second->answers()->pluck('body')->all());
    }

    public function test_adding_an_answer_keeps_the_answers_already_there(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.questions.store'), [
            'title' => 'سؤال اللوحة اللي هيتضاف له إجابة',
            'body' => 'سؤال اللوحة اللي هيتضاف له إجابة تانية.',
            'answers' => '- الإجابة الأصلية اللي مش هتتمسح',
            'licence' => 'all-rights-reserved',
            'wording' => 'paraphrase',
        ]);

        $question = Question::query()->firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.questions.answers.store', $question), [
                'body' => 'إجابة تانية اتكتبت من اللوحة',
            ])
            ->assertRedirect();

        $bodies = $question->answers()->pluck('body')->all();

        $this->assertCount(2, $bodies);
        $this->assertContains('الإجابة الأصلية اللي مش هتتمسح', $bodies);
        $this->assertContains('إجابة تانية اتكتبت من اللوحة', $bodies);
        $this->assertSame(2, $question->fresh()->answers_count);
    }

    public function test_a_pasted_batch_is_previewed_before_it_is_written(): void
    {
        $admin = $this->admin();

        $paste = "س: سؤال ملزوق عن الكحول العالمية\n"
            ."مصدر: https://example.com/alcohol\n"
            ."وسوم: كحول\n"
            ."- إجابة ملزوقة عن الكحول العالمية\n\n"
            ."س: سؤال ملزوق تانى عن التعتيق\n"
            ."- إجابة ملزوقة عن التعتيق\n";

        $this->actingAs($admin)
            ->post(route('admin.questions.import'), ['paste' => $paste, 'mode' => 'preview'])
            ->assertOk()
            ->assertSee(__('site.admin.preview_title'));

        $this->assertSame(0, Question::query()->count());

        $this->actingAs($admin)
            ->post(route('admin.questions.import'), ['paste' => $paste, 'mode' => 'run'])
            ->assertRedirect(route('admin.questions.index'));

        $this->assertSame(2, Question::query()->count());
        $this->assertSame(2, Answer::query()->count());
    }

    public function test_deleting_a_question_takes_its_answers_with_it(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.questions.store'), [
            'title' => 'سؤال للاختبار هيتحذف بعد كده',
            'body' => 'سؤال للاختبار هيتحذف بعد كده مع إجاباته.',
            'answers' => '- إجابة هتتحذف مع السؤال',
            'licence' => 'all-rights-reserved',
            'wording' => 'paraphrase',
        ]);

        $question = Question::query()->firstOrFail();

        $this->actingAs($admin)
            ->delete(route('admin.questions.destroy', $question))
            ->assertRedirect(route('admin.questions.index'));

        $this->assertSame(0, Question::query()->count());
        $this->assertSame(0, Answer::query()->count());
    }

    public function test_a_member_cannot_open_the_question_panel(): void
    {
        $this->actingAs($this->member())
            ->get(route('admin.questions.index'))
            ->assertForbidden();
    }

    public function test_the_paste_parser_reads_two_questions_and_reports_a_stray_answer(): void
    {
        $parsed = app(AdminPasteParser::class)->parse(
            "- إجابة بره أى سؤال\n"
            ."س: أول سؤال ملزوق\n"
            ."نص: نص أول سؤال ملزوق\n"
            ."وسوم: أ, ب\n"
            ."- إجابة أولى\n"
            ."سؤال: تانى سؤال ملزوق\n"
            ."- إجابة تانية\n"
        );

        $this->assertCount(2, $parsed['records']);
        $this->assertSame('أول سؤال ملزوق', $parsed['records'][0]['title']);
        $this->assertSame('نص أول سؤال ملزوق', $parsed['records'][0]['body']);
        $this->assertSame(['أ', 'ب'], $parsed['records'][0]['tags']);
        $this->assertCount(1, $parsed['records'][0]['answers']);
        $this->assertSame('تانى سؤال ملزوق', $parsed['records'][1]['title']);
        $this->assertSame('تانى سؤال ملزوق', $parsed['records'][1]['body']);
        $this->assertCount(1, $parsed['errors']);
    }
}
