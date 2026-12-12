<?php

namespace Tests\Feature;

use App\Models\PostEdit;
use App\Models\Question;
use App\Models\Tag;
use App\Models\User;
use App\Services\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuestionRetagTest extends TestCase
{
    use RefreshDatabase;

    private function member(array $attributes = []): User
    {
        return User::factory()->create($attributes + ['username' => 'tag_'.str()->random(10), 'reputation' => 100]);
    }

    public function test_trusted_members_can_apply_existing_tags_without_editing_the_post(): void
    {
        $author = $this->member();
        $thread = Question::create(['user_id' => $author->id, 'slug' => 'retag-fixture', 'title' => 'سؤال تجريبي عن التعتيق', 'body' => 'نص السؤال مش هيتغير بعد تعديل الوسوم.', 'status' => 'published']);
        $a = Tag::create(['name' => 'زيوت', 'slug' => 'oils']);
        $b = Tag::create(['name' => 'تعتيق', 'slug' => 'aging']);
        $thread->tags()->attach($a->id);
        $path = route('questions.retag.update', $thread);
        $data = ['tags' => [$b->id], 'version' => hash('sha256', (string) $a->id), 'body' => 'should not change'];
        foreach ([$author, $this->member(['reputation' => 99]), $this->member(['is_team' => true])] as $ineligible) {
            $this->actingAs($ineligible)->patch($path, $data)->assertForbidden();
        }
        $trusted = $this->member();
        $this->actingAs($trusted)->get(route('questions.retag.edit', $thread))->assertOk()->assertSee($b->name);
        $this->patch($path, $data)->assertRedirect($thread->url());
        $this->assertEquals([$b->id], $thread->tags()->pluck('tags.id')->all());
        $this->assertSame($thread->body, $thread->fresh()->body);
        $this->assertSame([$b->id], PostEdit::firstOrFail()->after['tags']);
        $this->assertEquals(1, $b->fresh()->questions_count);
        $this->get(route('post-edits.history', ['question', $thread->id]))->assertOk()->assertSee($trusted->name);
        $this->patch($path, $data)->assertConflict();
        $thread->update(['is_seeded' => true]);
        $this->patch($path, $data)->assertForbidden();
        $thread->update(['is_seeded' => false]);
        app(Settings::class)->set('community_retag', false);
        $this->patch($path, $data)->assertForbidden();
    }
}
