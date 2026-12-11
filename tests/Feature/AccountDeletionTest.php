<?php

namespace Tests\Feature;

use App\Models\Answer;
use App\Models\Comment;
use App\Models\Question;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountDeletionTest extends TestCase
{
    use RefreshDatabase;

    private function member(string $name): User
    {
        return User::query()->create([
            'name' => $name,
            'username' => 'del_'.str()->random(8),
            'email' => str()->random(8).'@example.test',
            'password' => bcrypt('secret-password'),
            'locale' => 'ar',
        ]);
    }

    private function comment(User $user, string $type, int $id, string $body): Comment
    {
        $comment = new Comment(['user_id' => $user->id, 'body' => $body]);
        $comment->commentable_type = $type;
        $comment->commentable_id = $id;
        $comment->save();

        return $comment;
    }

    public function test_deleting_an_account_takes_the_members_writing_with_it(): void
    {
        $leaving = $this->member('ماشي');
        $staying = $this->member('فاضل');

        $question = Question::create([
            'user_id' => $leaving->id,
            'title' => 'سؤال صاحب الحساب اللي بيمسح',
            'slug' => 'leaving-question',
            'body' => 'نص السؤال بالتفصيل الكافي للاختبار هنا.',
        ]);

        $answer = Answer::create([
            'question_id' => $question->id,
            'user_id' => $leaving->id,
            'body' => 'إجابة صاحب الحساب على سؤاله.',
        ]);

        $ownComment = $this->comment($leaving, Question::class, $question->id, 'تعليق صاحب الحساب.');
        $otherComment = $this->comment($staying, Question::class, $question->id, 'تعليق حد تاني على نفس السؤال.');
        $answerComment = $this->comment($staying, Answer::class, $answer->id, 'تعليق على الإجابة.');

        $otherQuestion = Question::create([
            'user_id' => $staying->id,
            'title' => 'سؤال حد تاني مالوش علاقة',
            'slug' => 'staying-question',
            'body' => 'نص السؤال بالتفصيل الكافي للاختبار هنا.',
        ]);

        $this->actingAs($leaving)->post('/account/delete', ['password' => 'secret-password', 'confirm_deletion' => '1'])
            ->assertRedirect('/');

        $this->assertNull(User::query()->find($leaving->id));
        $this->assertNull(Question::query()->find($question->id));
        $this->assertNull(Answer::query()->find($answer->id));
        $this->assertNull(Comment::query()->find($ownComment->id));
        $this->assertNull(Comment::query()->find($otherComment->id));
        $this->assertNull(Comment::query()->find($answerComment->id));

        $this->assertNotNull(Question::query()->find($otherQuestion->id));
        $this->assertNotNull(User::query()->find($staying->id));
    }

    public function test_a_correct_password_without_confirmation_keeps_the_account(): void
    {
        $member = $this->member('محاول');

        $this->actingAs($member)->post('/account/delete', ['password' => 'secret-password'])
            ->assertSessionHasErrors('confirm_deletion');

        $this->assertNotNull($member->fresh());
    }

    public function test_a_wrong_password_keeps_the_account(): void
    {
        $member = $this->member('محاول');

        $this->actingAs($member)->post('/account/delete', ['password' => 'wrong-password'])
            ->assertSessionHasErrors('password');

        $this->assertNotNull(User::query()->find($member->id));
    }

    public function test_the_member_sees_the_delete_form_on_their_own_profile_only(): void
    {
        $member = $this->member('صاحب الحساب');
        $other = $this->member('حد تاني');

        $this->actingAs($member)->get('/people/'.$member->username)
            ->assertStatus(200)
            ->assertSee(__('site.account.delete_title'));

        $this->actingAs($other)->get('/people/'.$member->username)
            ->assertStatus(200)
            ->assertDontSee(__('site.account.delete_title'));
    }
}
