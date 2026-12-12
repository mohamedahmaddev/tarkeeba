<?php

namespace Tests\Feature;

use App\Models\PostEdit;
use App\Models\Question;
use App\Models\User;
use App\Services\PostEdits;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PostEditTest extends TestCase
{
    use RefreshDatabase;

    private function user(array $attrs = []): User
    {
        return User::factory()->create(['username' => 'edits_'.str()->random(8)] + $attrs);
    }

    private function question(array $attrs = []): Question
    {
        return Question::create($attrs + ['user_id' => $this->user()->id, 'slug' => 'qa-edits-fixture', 'title' => 'سؤال عن كتابة التركيبة', 'body' => 'تفاصيل الاختبار القديمة لا تظهر للزائر.', 'status' => 'published']);
    }

    public function test_reviewed_question_edit_keeps_public_history_without_old_text(): void
    {
        $post = $this->question();
        $member = $this->user();
        $admin = $this->user(['is_admin' => true]);
        $body = 'تفاصيل الاختبار الجديدة بعد التصحيح.';
        $path = route('post-edits.store', ['question', $post->id]);
        $this->actingAs($member)->get(route('post-edits.create', ['question', $post->id]))->assertOk()->assertSee($post->body);
        file_put_contents(public_path('_post_edit_preview.html'), str_replace('http://localhost', 'http://127.0.0.1:8194', $this->get(route('post-edits.create', ['question', $post->id]))->getContent()));
        $this->post($path, ['title' => $post->title, 'body' => $body, 'summary' => 'وضحت الجملة', 'version' => app(PostEdits::class)->version($post)])->assertRedirect($post->url());
        $edit = PostEdit::firstOrFail();
        $this->assertSame('pending', $edit->status);
        $this->assertSame($post->body, $post->fresh()->body);
        $decide = route('admin.post-edits.review', $edit);
        $this->patch($decide, ['decision' => 'applied'])->assertForbidden();
        $this->actingAs($admin)->get(route('admin.post-edits.index'))->assertOk()->assertSee($post->body)->assertSee($body);
        $this->patch($decide, ['decision' => 'applied'])->assertRedirect();
        $this->assertSame($body, $post->fresh()->body);
        $this->get(route('post-edits.history', ['question', $post->id]))->assertOk()->assertSee($member->name)->assertDontSee($post->body);
    }

    public function test_answer_edit_cannot_replace_a_newer_version_and_can_be_rejected(): void
    {
        $answer = $this->question()->answers()->create(['user_id' => $this->user()->id, 'body' => 'ده كلام الإجابة الأولى قبل أي تعديل.']);
        $member = $this->user();
        $this->actingAs($member)->post(route('post-edits.store', ['answer', $answer->id]), ['body' => 'ده الكلام المقترح في تعديل الإجابة.', 'summary' => 'توضيح', 'version' => app(PostEdits::class)->version($answer)])->assertRedirect();
        $edit = PostEdit::firstOrFail();
        $answer->update(['body' => 'إجابة اتغيرت بالفعل بشكل مباشر.']);
        $this->actingAs($this->user(['is_admin' => true]))->patch(route('admin.post-edits.review', $edit), ['decision' => 'applied'])->assertConflict();
        $this->patch(route('admin.post-edits.review', $edit), ['decision' => 'rejected'])->assertRedirect();
        $this->assertSame('rejected', $edit->fresh()->status);
        $this->get(route('post-edits.history', ['answer', $answer->id]))->assertOk()->assertSee(__('site.post_edits.empty_history'));
    }

    public function test_imported_text_is_not_open_to_suggestions(): void
    {
        $post = $this->question(['is_seeded' => true]);
        $this->actingAs($this->user())->get(route('post-edits.create', ['question', $post->id]))->assertForbidden();
    }
}
