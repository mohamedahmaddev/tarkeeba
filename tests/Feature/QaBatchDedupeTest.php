<?php

namespace Tests\Feature;

use App\Models\Question;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QaBatchDedupeTest extends TestCase
{
    use RefreshDatabase;

    private function batch(): string
    {
        $answer = ['body' => 'إجابة واحدة كاملة بكلمات الموقع عشان السجل يعدي.'];
        $file = tempnam(sys_get_temp_dir(), 'qa-batch-').'.json';

        file_put_contents($file, json_encode(['records' => [
            ['title' => 'إيش أفضل عطر ثابت وفواح؟', 'body' => 'سؤال أول عن أفضل عطر ثابت.', 'source_url' => 'https://example.org/q/1', 'licence' => 'all-rights-reserved', 'answers' => [$answer]],
            ['title' => 'أفضل عطر ثابت وفواح إيه؟', 'body' => 'نفس السؤال بصياغة تانية خالص.', 'source_url' => 'https://example.org/q/2', 'licence' => 'all-rights-reserved', 'answers' => [$answer]],
            ['title' => 'إزاي أثبت نسبة العنبر في خلطة المسك؟', 'body' => 'سؤال مختلف تمامًا عن النسب.', 'source_url' => 'https://example.org/q/3', 'licence' => 'all-rights-reserved', 'answers' => [$answer]],
        ]], JSON_UNESCAPED_UNICODE));

        return $file;
    }

    public function test_a_repeat_inside_one_batch_is_held_back_before_any_write(): void
    {
        $this->artisan('qa:import', ['file' => $this->batch()])
            ->expectsOutputToContain('repeats record 0 in this batch')
            ->assertExitCode(0);

        $this->assertSame(2, Question::count());
        $this->assertNull(Question::query()->where('source_url', 'https://example.org/q/2')->first());
        $this->assertNotNull(Question::query()->where('source_url', 'https://example.org/q/3')->first());
    }

    public function test_a_dry_run_holds_the_repeat_back_too_and_writes_nothing(): void
    {
        $this->artisan('qa:import', ['file' => $this->batch(), '--dry-run' => true])
            ->expectsOutputToContain('repeats record 0 in this batch')
            ->assertExitCode(0);

        $this->assertSame(0, Question::count());
    }
}
