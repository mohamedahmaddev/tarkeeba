<?php

namespace Tests\Feature;

use App\Models\Answer;
use App\Models\Question;
use App\Models\Report;
use App\Models\User;
use App\Support\SiteSwitches;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The member side of the report queue: the button on a question and on an
 * answer, the two reasons list, and one open report per member per item.
 */
class ReportFormTest extends TestCase
{
    use RefreshDatabase;

    private function member(): User
    {
        return User::factory()->create(['username' => 'member_'.str()->random(6)]);
    }

    /** @return array{0: Question, 1: Answer} */
    private function thread(): array
    {
        $author = $this->member();

        $question = Question::query()->create([
            'user_id' => $author->id,
            'title' => 'سؤال للاختبار عن نسب تشغيل العطور',
            'slug' => 'swal-llakhtbar-'.str()->random(5),
            'body' => 'سؤال للاختبار عن نسب التشغيل والكحول والتثبيت.',
            'status' => 'published',
            'is_seeded' => false,
        ]);

        $answer = $question->answers()->create([
            'user_id' => $author->id,
            'body' => 'جواب للاختبار عن نسب التشغيل والكحول.',
            'licence' => 'site-original',
            'wording' => 'paraphrase',
            'is_seeded' => false,
        ]);

        return [$question, $answer];
    }

    public function test_a_signed_in_member_sees_the_button_on_the_question_and_on_an_answer(): void
    {
        [$question] = $this->thread();

        $this->actingAs($this->member())->get($question->url())
            ->assertOk()
            ->assertSee(__('site.report.button'))
            ->assertSee(route('reports.store', ['type' => 'question', 'id' => $question->id]), false)
            ->assertSee(route('reports.store', ['type' => 'answer', 'id' => $question->answers()->first()->id]), false);
    }

    public function test_a_visitor_who_is_not_signed_in_does_not_see_the_button(): void
    {
        [$question] = $this->thread();

        $this->get($question->url())
            ->assertOk()
            ->assertDontSee(route('reports.store', ['type' => 'question', 'id' => $question->id]), false);
    }

    public function test_the_switch_takes_the_button_off_without_a_deploy(): void
    {
        [$question] = $this->thread();
        $admin = User::factory()->create(['username' => 'admin_'.str()->random(6), 'is_admin' => true]);

        $payload = [];
        foreach (array_keys(SiteSwitches::all()) as $key) {
            $payload[$key] = '0';
        }
        foreach (array_keys(SiteSwitches::group('أقسام الموقع')) as $key) {
            $payload[$key] = '1';
        }

        $this->actingAs($admin)->patch('/admin/settings', $payload)->assertRedirect();

        $this->actingAs($this->member())->get($question->url())
            ->assertOk()
            ->assertDontSee(__('site.report.button'))
            ->assertDontSee(route('reports.store', ['type' => 'question', 'id' => $question->id]), false);
    }

    public function test_a_member_reports_a_question_and_a_second_press_does_not_duplicate_it(): void
    {
        [$question] = $this->thread();
        $member = $this->member();

        $this->actingAs($member)
            ->post(route('reports.store', ['type' => 'question', 'id' => $question->id]), [
                'reason' => 'wrong',
                'details' => 'النسب هنا خطر',
            ])
            ->assertRedirect()
            ->assertSessionHas('status', __('site.report.thanks'));

        $this->assertSame(1, Report::query()->count());

        $this->actingAs($member)
            ->post(route('reports.store', ['type' => 'question', 'id' => $question->id]), [
                'reason' => 'spam',
                'details' => 'تاني مرة',
            ])
            ->assertRedirect();

        $this->assertSame(1, Report::query()->count(), 'a second report from the same member on the same item is not a new row');
        $this->assertSame('wrong', Report::query()->first()->reason);
    }

    public function test_a_member_reports_an_answer_and_it_lands_in_the_queue(): void
    {
        [$question, $answer] = $this->thread();
        $member = $this->member();

        $this->actingAs($member)
            ->post(route('reports.store', ['type' => 'answer', 'id' => $answer->id]), ['reason' => 'abuse'])
            ->assertRedirect();

        $report = Report::query()->firstOrFail();
        $this->assertSame('answer', $report->reportable_type);
        $this->assertSame($answer->id, (int) $report->reportable_id);

        $admin = User::factory()->create(['username' => 'admin_'.str()->random(6), 'is_admin' => true]);
        $this->actingAs($admin)->get('/admin/reports')->assertOk()->assertSee($question->title);
    }

    public function test_a_reason_that_is_not_on_the_list_is_refused(): void
    {
        [$question] = $this->thread();

        $this->actingAs($this->member())
            ->post(route('reports.store', ['type' => 'question', 'id' => $question->id]), ['reason' => 'made-up'])
            ->assertSessionHasErrors('reason');

        $this->assertSame(0, Report::query()->count());
    }
}
