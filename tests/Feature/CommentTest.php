<?php

namespace Tests\Feature;

use App\Models\Answer;
use App\Models\Comment;
use App\Models\Question;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function question(string $slug = 'comment-target-question'): Question
    {
        $asker = $this->member('السائل');

        return Question::create([
            'user_id' => $asker->id,
            'title' => 'سؤال اختبار التعليقات',
            'slug' => $slug,
            'body' => 'نص السؤال بالتفصيل الكافي للاختبار هنا.',
        ]);
    }

    private function member(string $name = 'عضو اختبار', bool $admin = false): User
    {
        $user = User::query()->create([
            'name' => $name,
            'username' => 'commenter_'.str()->random(8),
            'email' => str()->random(8).'@example.test',
            'password' => bcrypt('secret-password'),
            'locale' => 'ar',
        ]);

        if ($admin) {
            $user->forceFill(['is_admin' => true])->save();
        }

        return $user->refresh();
    }

    public function test_guest_cannot_comment(): void
    {
        $question = $this->question();

        $this->post(route('comments.store', ['question', $question->id]), ['body' => 'تعليق من غير تسجيل'])
            ->assertRedirect(route('login'));

        $this->assertDatabaseCount('comments', 0);
    }

    public function test_member_comments_on_a_question_and_it_shows_on_the_page(): void
    {
        $question = $this->question();
        $user = $this->member();

        $this->actingAs($user)
            ->post(route('comments.store', ['question', $question->id]), ['body' => 'جرّبت النسبة ٣٠٪ وطلعت حلوة'])
            ->assertRedirect();

        $comment = Comment::query()->sole();
        $this->assertSame($question->id, (int) $comment->commentable_id);
        $this->assertSame('question', $comment->commentable_type);
        $this->assertSame($user->id, (int) $comment->user_id);

        $this->get($question->url())
            ->assertStatus(200)
            ->assertSee('جرّبت النسبة ٣٠٪ وطلعت حلوة')
            ->assertSee('comment-'.$comment->id);
    }

    public function test_member_comments_on_an_answer(): void
    {
        $question = $this->question();
        $answer = $question->answers()->create([
            'user_id' => $this->member('المجيب')->id,
            'body' => 'جرب تعتيق عشرة أيام بدل واحد وعشرين وشوف الفرق بنفسك.',
        ]);
        $user = $this->member();

        $this->actingAs($user)
            ->post(route('comments.store', ['answer', $answer->id]), ['body' => 'وكمان الكحول ٩٥ أنضف'])
            ->assertRedirect();

        $comment = Comment::query()->sole();
        $this->assertSame('answer', $comment->commentable_type);
        $this->assertSame($answer->id, (int) $comment->commentable_id);
        $this->assertSame($answer->question->id, $comment->question()?->id);

        $this->get($answer->question->url())->assertSee('وكمان الكحول ٩٥ أنضف');
    }

    public function test_comment_body_is_required_and_short(): void
    {
        $question = $this->question();
        $user = $this->member();

        $this->actingAs($user)
            ->post(route('comments.store', ['question', $question->id]), ['body' => ''])
            ->assertSessionHasErrors('body');

        $this->actingAs($user)
            ->post(route('comments.store', ['question', $question->id]), ['body' => str_repeat('ا', 601)])
            ->assertSessionHasErrors('body');

        $this->assertDatabaseCount('comments', 0);
    }

    public function test_unknown_comment_target_is_404(): void
    {
        $user = $this->member();

        $this->actingAs($user)->post('/comments/question/999999', ['body' => 'تعليق'])->assertStatus(404);
        $this->actingAs($user)->post('/comments/formula/1', ['body' => 'تعليق'])->assertStatus(404);
    }

    public function test_author_can_delete_own_comment(): void
    {
        $question = $this->question();
        $user = $this->member();

        $comment = $question->comments()->create(['user_id' => $user->id, 'body' => 'هحذفه']);

        $this->actingAs($user)->delete(route('comments.destroy', $comment))->assertRedirect();
        $this->assertDatabaseMissing('comments', ['id' => $comment->id]);
    }

    public function test_other_member_cannot_delete_a_comment(): void
    {
        $question = $this->question();
        $author = $this->member();
        $other = $this->member();

        $comment = $question->comments()->create(['user_id' => $author->id, 'body' => 'مش بتاعك']);

        $this->actingAs($other)->delete(route('comments.destroy', $comment))->assertStatus(403);
        $this->assertDatabaseHas('comments', ['id' => $comment->id]);
    }

    public function test_admin_can_delete_any_comment(): void
    {
        $question = $this->question();
        $author = $this->member();
        $admin = $this->member('مشرف', true);

        $comment = $question->comments()->create(['user_id' => $author->id, 'body' => 'هيتحذف']);

        $this->actingAs($admin)->delete(route('comments.destroy', $comment))->assertRedirect();
        $this->assertDatabaseMissing('comments', ['id' => $comment->id]);
    }
}
