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
}
