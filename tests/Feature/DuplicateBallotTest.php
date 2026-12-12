<?php

namespace Tests\Feature;

use App\Models\Question;
use App\Models\User;
use App\Services\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DuplicateBallotTest extends TestCase
{
    use RefreshDatabase;

    private function member(array $fields = []): User
    {
        return User::factory()->create($fields + ['username' => 'ballot_'.str()->random(10), 'reputation' => 100]);
    }

    private function thread(?User $author = null): Question
    {
        return Question::create(['user_id' => ($author ?? $this->member())->id, 'slug' => str()->random(12), 'title' => 'سؤال مكرر ضمن الاختبار', 'body' => 'تفاصيل السؤال المؤقت للمراجعة.', 'status' => 'published']);
    }

    public function test_three_matching_voters_close_and_three_fresh_votes_reopen(): void
    {
        $thread = $this->thread();
        $canonical = $this->thread();
        $different = $this->thread();
        $first = $this->member();
        $second = $this->member();
        $third = $this->member();
        $path = route('duplicate-ballots.store', $thread);
        $close = ['action' => 'close', 'canonical' => $canonical->slug];
        $this->actingAs($first)->get($thread->url())->assertOk()->assertSee(__('site.duplicate_ballots.close'));
        $this->post($path, $close)->assertRedirect();
        $this->post($path, $close)->assertRedirect();
        $this->actingAs($second)->post($path, $close)->assertRedirect();
        $this->actingAs($this->member())->post($path, ['action' => 'close', 'canonical' => $different->slug])->assertRedirect();
        $this->assertNull($thread->fresh()->duplicate_of_id);
        $this->actingAs($third)->post($path, $close)->assertRedirect();
        $this->assertSame($canonical->id, $thread->fresh()->duplicate_of_id);
        $this->get($thread->url())->assertOk()->assertSee(__('site.duplicate_ballots.reopen'));
        foreach ([$first, $second] as $voter) {
            $this->actingAs($voter)->post($path, ['action' => 'reopen'])->assertRedirect();
        }
        $this->assertSame($canonical->id, $thread->fresh()->duplicate_of_id);
        $this->actingAs($third)->post($path, ['action' => 'reopen'])->assertRedirect();
        $this->assertNull($thread->fresh()->duplicate_of_id);
        $this->actingAs($first)->post($path, $close)->assertRedirect();
        $this->assertNull($thread->fresh()->duplicate_of_id);
    }

    public function test_unqualified_members_and_invalid_targets_cannot_vote(): void
    {
        $author = $this->member();
        $thread = $this->thread($author);
        $canonical = $this->thread();
        $path = route('duplicate-ballots.store', $thread);
        $payload = ['action' => 'close', 'canonical' => $canonical->slug];
        foreach ([$author, $this->member(['reputation' => 99]), $this->member(['is_seeded' => true])] as $member) {
            $this->actingAs($member)->post($path, $payload)->assertForbidden();
        }
        $this->actingAs($this->member())->post($path, ['action' => 'close', 'canonical' => $thread->slug])->assertUnprocessable();
        app(Settings::class)->set('duplicate_ballots', false);
        $this->post($path, $payload)->assertForbidden();
        $this->assertDatabaseCount('duplicate_ballots', 0);
    }
}
