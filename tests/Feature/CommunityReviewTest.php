<?php

namespace Tests\Feature;

use App\Models\Question;
use App\Models\Report;
use App\Models\User;
use App\Services\CommunityReview;
use App\Services\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommunityReviewTest extends TestCase
{
    use RefreshDatabase;

    private function member(array $attributes = []): User
    {
        return User::factory()->create(['username' => 'review_'.str()->random(10)] + $attributes);
    }

    private function question(User $author): Question
    {
        return Question::create(['user_id' => $author->id, 'slug' => str()->random(12), 'title' => 'سؤال يحتاج مراجعة', 'body' => 'تفاصيل الاختبار للمراجعة.', 'status' => 'published']);
    }

    private function flag(Question $question, User $reporter): Report
    {
        return Report::create(['user_id' => $reporter->id, 'reportable_type' => $question->getMorphClass(), 'reportable_id' => $question->id, 'reason' => 'spam', 'details' => 'private review note']);
    }

    public function test_only_eligible_real_members_can_access_or_submit_review(): void
    {
        $flag = $this->flag($this->question($this->member()), $this->member());
        $path = route('community-review.store', $flag);
        $this->get(route('community-review.index'))->assertRedirect(route('login'));

        foreach ([['reputation' => 99], ['is_seeded' => true], ['is_community_account' => true], ['is_team' => true]] as $attributes) {
            $member = $this->member($attributes + ['reputation' => CommunityReview::MIN_REPUTATION]);
            $this->actingAs($member)->post($path, ['recommendation' => 'escalate'])->assertForbidden();
        }
        $banned = $this->member(['banned_at' => now(), 'reputation' => CommunityReview::MIN_REPUTATION]);
        $this->actingAs($banned)->post($path, ['recommendation' => 'escalate'])->assertRedirect()->assertSessionHasErrors();
        $this->assertNull($flag->fresh()->community_action);
    }

    public function test_recommendation_keeps_final_decision_with_admins_and_hides_private_notes(): void
    {
        $reporter = $this->member(['name' => 'private reporter identity']);
        $question = $this->question($this->member());
        $this->actingAs($reporter)->post(route('reports.store', ['type' => 'question', 'id' => $question->id]), ['reason' => 'spam', 'details' => 'private review note'])->assertRedirect();
        $flag = Report::query()->firstOrFail();
        $reviewer = $this->member(['reputation' => CommunityReview::MIN_REPUTATION]);
        $this->actingAs($reviewer)->get(route('community-review.index'))->assertOk()->assertSee($question->title)->assertDontSee('private review note')->assertDontSee('private reporter identity');
        $this->post(route('community-review.store', $flag), ['recommendation' => 'escalate'])->assertRedirect(route('community-review.index'));
        $this->assertSame(Report::STATUS_OPEN, $flag->fresh()->status);
        $this->assertSame('escalate', $flag->fresh()->community_action);
        $this->assertSame('published', $question->fresh()->status);
        $this->get(route('community-review.index'))->assertDontSee($question->title);
        $this->post(route('community-review.store', $flag), ['recommendation' => 'keep'])->assertNotFound();

        $admin = $this->member(['is_admin' => true]);
        $this->actingAs($admin)->get(route('admin.reports.index'))->assertOk()->assertSee(__('site.community_review.escalate'))->assertSee('private review note');
    }

    public function test_own_reports_own_posts_and_disabled_queue_cannot_be_reviewed(): void
    {
        $reviewer = $this->member(['reputation' => CommunityReview::MIN_REPUTATION]);
        $this->actingAs($reviewer);
        $ownReport = $this->flag($this->question($this->member()), $reviewer);
        $ownPost = $this->flag($this->question($reviewer), $this->member());
        foreach ([$ownReport, $ownPost] as $flag) {
            $this->post(route('community-review.store', $flag), ['recommendation' => 'escalate'])->assertNotFound();
        }
        app(Settings::class)->set('community_review', false);
        $this->get(route('community-review.index'))->assertForbidden();
    }
}
