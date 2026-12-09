<?php

namespace Tests\Feature;

use App\Models\Answer;
use App\Models\Question;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QaImportTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(): string
    {
        return base_path('tests/fixtures/qa-import.json');
    }

    public function test_it_imports_questions_answers_sources_licences_and_tags(): void
    {
        $this->artisan('qa:import', ['file' => $this->fixture(), '--batch' => 'test-1'])->assertExitCode(0);

        $this->assertSame(2, Question::count());
        $this->assertSame(3, Answer::count());

        $question = Question::query()->where('source_url', 'https://example.org/questions/12345')->firstOrFail();
        $this->assertSame('CC-BY-SA-4.0', $question->licence);
        $this->assertSame('paraphrase', $question->wording);
        $this->assertSame('test-1', $question->import_batch);
        $this->assertSame(2, (int) $question->answers_count);
        $this->assertCount(2, $question->tags);
        $this->assertSame(0, (int) $question->votes_count);

        $verbatim = Question::query()->where('source_url', 'https://example.org/questions/99999')->firstOrFail();
        $this->assertSame('verbatim', $verbatim->wording);
        $this->assertSame('صانع من القاهرة', $verbatim->asked_by);

        // The record names the answer's writer, and the importer drops it: the
        // comment link is the attribution, not a person's name on the site.
        $answer = $verbatim->answers()->firstOrFail();
        $this->assertNull($answer->author_name);
        $this->assertSame('verbatim', $answer->wording);

        $account = User::query()->where('username', 'qa-import')->firstOrFail();
        $this->assertTrue($account->is_team);
        $this->assertTrue($account->is_seeded);
        $this->assertSame(0, (int) $account->reputation);
    }

    public function test_a_second_run_duplicates_nothing(): void
    {
        $this->artisan('qa:import', ['file' => $this->fixture()])->assertExitCode(0);
        $before = [Question::count(), Answer::count()];

        $this->artisan('qa:import', ['file' => $this->fixture()])->assertExitCode(0);

        $this->assertSame($before, [Question::count(), Answer::count()]);
        $this->assertSame(2, Question::query()->distinct()->count('import_key'));
    }

    public function test_it_refuses_verbatim_text_under_a_licence_that_does_not_allow_reuse(): void
    {
        $this->artisan('qa:import', ['file' => $this->fixture()])->assertExitCode(0);

        $this->assertNull(Question::query()->where('source_url', 'https://example.org/questions/11111')->first());
        $this->assertNull(Question::query()->where('source_url', 'https://example.org/questions/22222')->first());
    }

    public function test_a_dry_run_writes_nothing(): void
    {
        $this->artisan('qa:import', ['file' => $this->fixture(), '--dry-run' => true])->assertExitCode(0);

        $this->assertSame(0, Question::count());
        $this->assertSame(0, Answer::count());
        $this->assertSame(0, User::count());
    }

    public function test_a_single_record_file_is_accepted_and_keeps_the_record_note(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'qa-one-').'.json';
        file_put_contents($file, json_encode([
            'title' => 'هل زيت اللوتس بتاع الشركة زي بتاع بيت الزيوت؟',
            'body' => 'سؤال واحد في ملف واحد، زي اللي بيوصل من الحصاد.',
            'source_url' => 'https://example.org/questions/77777',
            'source_label' => 'جروب تجريبي',
            'source_platform' => 'facebook_group',
            'published_at' => '2026-12-08',
            'published_at_note' => 'التاريخ نسبي في المصدر، اتحسب على أول الشهر.',
            'licence' => 'all-rights-reserved',
            'wording' => 'paraphrase',
            'omitted' => 'كومنت دعاية لمورد فيه أرقام تليفونات، اتشال.',
            'answers' => [[
                'author_name' => 'صاحب تعليق',
                'body' => 'الإجابة معادة الصياغة بكلمات الموقع.',
                'licence' => 'all-rights-reserved',
                'source_url' => 'https://example.org/questions/77777#c1',
            ]],
        ], JSON_UNESCAPED_UNICODE));

        $this->artisan('qa:import', ['file' => $file, '--batch' => 'test-one'])->assertExitCode(0);

        $question = Question::query()->where('source_url', 'https://example.org/questions/77777')->firstOrFail();
        $this->assertSame(1, Answer::count());
        $this->assertStringContainsString('التاريخ نسبي', $question->import_note);
        $this->assertStringContainsString('دعاية لمورد', $question->import_note);
    }

    public function test_a_dry_run_reports_a_question_close_to_a_published_one(): void
    {
        $this->artisan('qa:import', ['file' => $this->fixture()])->assertExitCode(0);
        $before = [Question::count(), Answer::count()];

        $published = Question::query()->firstOrFail();
        $file = tempnam(sys_get_temp_dir(), 'qa-near-').'.json';
        file_put_contents($file, json_encode([
            'records' => [[
                'title' => $published->title.'؟',
                'body' => 'نفس السؤال تقريبا بصياغة تانية.',
                'source_url' => 'https://example.org/questions/88888',
                'licence' => 'all-rights-reserved',
                'wording' => 'paraphrase',
                'answers' => [['body' => 'إجابة قصيرة بس طويلة بما يكفي للاختبار.']],
            ]],
        ], JSON_UNESCAPED_UNICODE));

        $this->artisan('qa:import', ['file' => $file, '--dry-run' => true])
            ->expectsOutputToContain('close to the published question')
            ->assertExitCode(0);

        $this->assertSame($before, [Question::count(), Answer::count()]);
    }

    public function test_a_commenters_name_is_dropped_by_default_and_the_alias_flag_kept(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'qa-name-').'.json';
        file_put_contents($file, json_encode([
            'title' => 'هل اللوتس بتاع الشركة زي بتاع بيت الزيوت؟',
            'body' => 'سؤال عن الفرق بين الاتنين في السعر والريحة.',
            'source_url' => 'https://example.org/questions/66666',
            'licence' => 'all-rights-reserved',
            'wording' => 'paraphrase',
            'answers' => [[
                'author_name' => 'اسم من الجروب',
                'author_is_alias' => true,
                'body' => 'إجابة معادة الصياغة بكلمات الموقع، واللينك جنبها.',
                'source_url' => 'https://example.org/questions/66666#c1',
            ]],
        ], JSON_UNESCAPED_UNICODE));

        $this->artisan('qa:import', ['file' => $file])->assertExitCode(0);

        $answer = Answer::query()->firstOrFail();
        $this->assertNull($answer->author_name);
        $this->assertSame('https://example.org/questions/66666#c1', $answer->source_url);
        $this->assertTrue($answer->author_is_alias);
    }

    public function test_a_name_the_source_published_is_kept_only_when_asked_for(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'qa-name2-').'.json';
        file_put_contents($file, json_encode([
            'title' => 'كحول ٩٦ ولا ٧٠ في الخلطة؟',
            'body' => 'سؤال عن نسبة الكحول المناسبة للخلط.',
            'source_url' => 'https://example.org/questions/55555',
            'licence' => 'cc-by-sa',
            'wording' => 'paraphrase',
            'answers' => [[
                'author_name' => 'صاحب الإجابة',
                'body' => 'إجابة منشورة بالاسم في المصدر نفسه.',
                'source_url' => 'https://example.org/questions/55555#c1',
            ]],
        ], JSON_UNESCAPED_UNICODE));

        $this->artisan('qa:import', ['file' => $file, '--keep-names' => true])->assertExitCode(0);

        $this->assertSame('صاحب الإجابة', Answer::query()->firstOrFail()->author_name);
    }

    public function test_the_note_keeps_what_was_left_out_without_naming_anyone(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'qa-note-').'.json';
        file_put_contents($file, json_encode([
            'title' => 'هل زيوت لوتس أحسن من غيرها؟',
            'body' => 'سؤال عن زيوت لوتس ومقارنتها بغيره.',
            'source_url' => 'https://example.org/questions/44444',
            'licence' => 'all-rights-reserved',
            'wording' => 'paraphrase',
            'omitted' => [['author_name' => 'اسم حد', 'reason' => 'إعلان مورد اتشال.']],
            'answers' => [['body' => 'إجابة معادة الصياغة بكلمات الموقع.']],
        ], JSON_UNESCAPED_UNICODE));

        $this->artisan('qa:import', ['file' => $file])->assertExitCode(0);

        $note = Question::query()->firstOrFail()->import_note;
        $this->assertStringContainsString('إعلان مورد اتشال', $note);
        $this->assertStringNotContainsString('اسم حد', $note);
    }

    public function test_an_imported_question_shows_its_source_on_the_page(): void
    {
        $this->artisan('qa:import', ['file' => base_path('database/data/qa/harvest-1.json'), '--batch' => 'harvest-1'])
            ->assertExitCode(0);

        $question = Question::query()->where('import_batch', 'harvest-1')->firstOrFail();
        $answer = $question->answers()->firstOrFail();

        $page = $this->get($question->url());
        $page->assertOk();
        $page->assertSee($question->source_url, false);
        $page->assertSee($question->source_label);
        $page->assertSee(__('qa.show.rewritten'));
        $page->assertSee($answer->source_url, false);
        $page->assertDontSee(__('qa.show.sample_notice'));
        $this->assertNull($answer->author_name);
    }

    public function test_a_too_short_answer_is_skipped_and_the_question_still_lands(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'qa-short-').'.json';
        file_put_contents($file, json_encode([
            'title' => 'نسبة تشغيل ديسجين جولدن مان الشركسي',
            'body' => 'سؤال عن نسبة التشغيل لو الخلطة هتتعتيق شهر أو أكتر.',
            'source_url' => 'https://example.org/questions/33333',
            'licence' => 'all-rights-reserved',
            'wording' => 'paraphrase',
            'answers' => [
                ['body' => 'كانت شغالة على ٢٠ وطلعت قوية جدًا معاه.'],
                ['body' => '٢٥٪.'],
            ],
        ], JSON_UNESCAPED_UNICODE));

        $this->artisan('qa:import', ['file' => $file])
            ->expectsOutputToContain('under 10, so the answer was skipped')
            ->assertExitCode(0);

        $question = Question::query()->firstOrFail();
        $this->assertSame(1, $question->answers()->count());
        $this->assertSame(1, (int) $question->answers_count);
    }

    public function test_a_record_whose_answers_are_all_too_short_is_still_refused(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'qa-short2-').'.json';
        file_put_contents($file, json_encode([
            'title' => 'سؤال كل إجاباته قصيرة أوي',
            'body' => 'سؤال تجريبي عشان نتأكد إن السجل بيترفض لما مفيش إجابة كاملة.',
            'source_url' => 'https://example.org/questions/22222',
            'licence' => 'all-rights-reserved',
            'wording' => 'paraphrase',
            'answers' => [['body' => '٢٥٪.']],
        ], JSON_UNESCAPED_UNICODE));

        $this->artisan('qa:import', ['file' => $file])->assertExitCode(0);

        $this->assertSame(0, Question::count());
    }

    private function tempCorpus(array $records): string
    {
        $path = storage_path('app/qa-tmp-'.str()->random(8).'.json');
        @mkdir(dirname($path), 0777, true);
        file_put_contents($path, json_encode(['records' => $records], JSON_UNESCAPED_UNICODE));

        return $path;
    }

    /** @return array<string, mixed> */
    private function record(string $title, string $body, array $extra = []): array
    {
        return array_merge([
            'title' => $title,
            'body' => $body,
            'source_url' => 'https://example.org/groups/1/posts/77',
            'source_label' => 'جروب تجربة',
            'licence' => 'all-rights-reserved',
            'wording' => 'paraphrase',
            'answers' => [['body' => 'إجابة كافية للاختبار عن النسب والتعتيق بالتفصيل.']],
        ], $extra);
    }

    public function test_a_reworded_title_updates_the_same_question_instead_of_opening_a_second_one(): void
    {
        $body = 'سؤال طويل بما يكفي للاختبار عن تركيبة المسك مع الفازلين وطريقة عملها بالتفصيل.';

        $first = $this->tempCorpus([$this->record('خلطة المسك مع الفازلين: النسب والمقادير', $body)]);
        $this->artisan('qa:import', ['file' => $first, '--batch' => 'w'])->assertExitCode(0);
        $this->assertSame(1, Question::count());

        $second = $this->tempCorpus([$this->record('تركيبة المسك مع الفازلين: النسب والمقادير', $body)]);
        $this->artisan('qa:import', ['file' => $second, '--batch' => 'w'])->assertExitCode(0);

        $this->assertSame(1, Question::count());
        $this->assertSame('تركيبة المسك مع الفازلين: النسب والمقادير', Question::query()->firstOrFail()->title);
        $this->assertSame(1, Answer::count());
    }

    public function test_the_follow_ups_from_a_thread_come_in_as_comments_one_level_deep(): void
    {
        $record = $this->record(
            'تركيب كحول بيراميدز مع الزيوت التقيلة',
            'سؤال طويل بما يكفي للاختبار عن تركيب الكحول مع الزيوت التقيلة والنسبة الشغالة.',
            [
                'comments' => [['body' => 'نفس السؤال اتكرر في الجروب، وده ملخص اللي اتقال.']],
                'answers' => [[
                    'body' => 'النسبة اللي بتتكرر 20-25% زيت والتعتيق شهر.',
                    'comments' => [[
                        'body' => 'ولو النسبة طلعت 30% إيه اللي يحصل؟',
                        'replies' => [['body' => 'بيتقل وبيتعكر، والأفضل ترجع لـ25%.']],
                    ]],
                ]],
            ]
        );

        $path = $this->tempCorpus([$record]);
        $this->artisan('qa:import', ['file' => $path, '--batch' => 'c'])->assertExitCode(0);

        $question = Question::query()->firstOrFail();
        $answer = $question->answers()->firstOrFail();

        $this->assertSame(1, $question->comments()->count());
        $reply = $answer->comments()->where('body', 'ولو النسبة طلعت 30% إيه اللي يحصل؟')->firstOrFail();
        $deep = $answer->comments()->where('body', 'بيتقل وبيتعكر، والأفضل ترجع لـ25%.')->firstOrFail();
        $this->assertNull($reply->parent_id);
        $this->assertSame($reply->id, (int) $deep->parent_id);

        $this->artisan('qa:import', ['file' => $path, '--batch' => 'c'])->assertExitCode(0);
        $this->assertSame(1, $question->comments()->count());
        $this->assertSame(2, $answer->comments()->count());
    }
}
