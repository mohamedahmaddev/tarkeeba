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

        $answer = $verbatim->answers()->firstOrFail();
        $this->assertSame('كاتب الإجابة الأصلية', $answer->author_name);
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
}
