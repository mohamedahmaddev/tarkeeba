<?php

namespace Tests\Feature;

use App\Models\Question;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A group record now goes up in the member's own words. The page says so, the
 * source link stays beside it, and anything commercial is refused on the way in.
 */
class QuotedRecordTest extends TestCase
{
    use RefreshDatabase;

    private function corpus(array $records): string
    {
        $path = storage_path('app/quoted-test.json');
        @mkdir(dirname($path), 0775, true);
        file_put_contents($path, json_encode(['records' => $records], JSON_UNESCAPED_UNICODE));

        return $path;
    }

    private function record(array $overrides = []): array
    {
        return array_merge([
            'title' => 'كحول بيو كيم موجود فين في الجامع الاحمر',
            'body' => 'سؤال عن مكان بيع كحول بيو كيم في منطقة الجامع الاحمر، والردود دارت حول المحلات القريبة.',
            'source_url' => 'https://www.facebook.com/groups/658672759525736/posts/1167002552026085/',
            'source_label' => 'مستلزمات وعطور الجامع الاحمر — جروب فيسبوك عام',
            'source_platform' => 'facebook_group',
            'licence' => 'all-rights-reserved',
            'wording' => 'quoted',
            'answers' => [
                ['body' => 'بيو كيم موجود عند العطارين اللي في الشارع اللي ورا الجامع، ومش محتاج تسأل كتير.', 'wording' => 'quoted'],
            ],
        ], $overrides);
    }

    public function test_a_group_record_goes_up_in_the_members_own_words_and_says_so(): void
    {
        $this->artisan('qa:import', ['file' => $this->corpus([$this->record()]), '--batch' => 'quoted-1'])
            ->assertExitCode(0);

        $question = Question::query()->firstOrFail();
        $this->assertSame('quoted', $question->wording);

        $page = $this->get($question->url());
        $page->assertOk();
        $page->assertSee(__('qa.show.quoted_notice', ['source' => $question->source_label]), false);
        $page->assertSee(__('qa.show.quoted_chip'));
        $page->assertSee('https://www.facebook.com/groups/658672759525736/posts/1167002552026085/', false);
    }

    public function test_a_phone_number_in_the_question_stops_the_record(): void
    {
        $this->artisan('qa:import', [
            'file' => $this->corpus([$this->record(['body' => 'سؤال عن كحول، وكلمني على 01012345678 لو عايز تعرف.'])]),
            '--batch' => 'quoted-2',
        ])->assertExitCode(0);

        $this->assertSame(0, Question::count());
    }

    public function test_an_answer_with_a_price_or_a_supplier_line_is_dropped(): void
    {
        $record = $this->record([
            'answers' => [
                ['body' => 'الكحول عندي ب 150 جنيه للتر، وده سعر كويس.', 'wording' => 'quoted'],
                ['body' => 'بيو كيم موجود عند العطارين اللي ورا الجامع، وده مكان معروف.', 'wording' => 'quoted'],
            ],
        ]);

        $this->artisan('qa:import', ['file' => $this->corpus([$record]), '--batch' => 'quoted-3'])
            ->assertExitCode(0);

        $question = Question::query()->firstOrFail();
        $this->assertSame(1, $question->answers()->count());
        $this->assertStringContainsString('ورا الجامع', $question->answers()->firstOrFail()->body);
    }

    public function test_quoted_wording_is_refused_when_the_record_names_no_group(): void
    {
        $this->artisan('qa:import', [
            'file' => $this->corpus([$this->record(['source_platform' => 'reddit'])]),
            '--batch' => 'quoted-4',
        ])->assertExitCode(0);

        $this->assertSame(0, Question::count());
    }
}
