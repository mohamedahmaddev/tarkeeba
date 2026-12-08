<?php

namespace Tests\Feature;

use App\Models\Answer;
use App\Models\Question;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function ask(string $slug = 'qa-test-question', bool $seeded = false): Question
    {
        $user = $this->member();

        if ($seeded) {
            $user->forceFill(['is_seeded' => true])->save();
        }

        $question = Question::create([
            'user_id' => $user->id,
            'title' => 'سؤال اختبار عن التعتيق',
            'slug' => $slug,
            'body' => 'نص السؤال بالتفصيل الكافي للاختبار هنا.',
        ]);

        if ($seeded) {
            $question->forceFill(['is_seeded' => true])->save();
        }

        return $question->refresh();
    }

    private function member(string $name = 'عضو اختبار'): User
    {
        return User::query()->create([
            'name' => $name,
            'username' => 'member_'.str()->random(8),
            'email' => str()->random(8).'@example.test',
            'password' => bcrypt('secret-password'),
            'locale' => 'ar',
        ]);
    }

    public function test_public_can_read_questions_and_tags(): void
    {
        $question = $this->ask('public-read-question');
        $tag = Tag::query()->firstOrCreate(['name' => 'مسك'], ['slug' => 'misk']);
        $question->tags()->syncWithoutDetaching([$tag->id]);

        $this->get('/questions')->assertStatus(200);
        $this->get($question->url())->assertStatus(200)->assertSee($question->title);
        $this->get('/tags')->assertStatus(200);
        $this->get($question->tags->first()->url())->assertStatus(200);
        $this->get('/en/questions')->assertRedirect();
        $this->get('/search?q=عنبر')->assertStatus(200);
    }

    public function test_guest_cannot_post(): void
    {
        $this->post('/questions', [])->assertRedirect('/login');
        $question = $this->ask('guest-post-question');
        $this->post('/questions/'.$question->slug.'/answers', [])->assertRedirect('/login');
    }

    public function test_member_can_ask_a_question_with_tags(): void
    {
        $user = $this->member();

        $this->actingAs($user)->post('/questions', [
            'title' => 'إزاي أخلط المسك مع العنبر بنسبة ثابتة؟',
            'body' => 'جربت نسب كتير وكل مرة النتيجة مختلفة، عايز طريقة تثبيت واضحة.',
            'tags' => ['مسك', 'نسب'],
        ])->assertRedirect();

        $question = Question::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertSame(2, $question->tags()->count());
        $this->assertTrue(Tag::query()->where('name', 'مسك')->exists());
        $this->assertGreaterThan(0, $user->fresh()->reputation);
    }

    public function test_answer_can_be_accepted_and_is_listed_first(): void
    {
        $asker = $this->member('السائل');
        $answerer = $this->member('المجيب');

        $question = Question::create([
            'user_id' => $asker->id,
            'title' => 'سؤال اختبار عن التعتيق',
            'slug' => 'test-aging-question',
            'body' => 'نص السؤال بالتفصيل الكافي للاختبار هنا.',
        ]);

        $this->actingAs($answerer)->post('/questions/'.$question->slug.'/answers', [
            'body' => 'جرب تعتيق عشرة أيام بدل واحد وعشرين وشوف الفرق بنفسك.',
        ])->assertRedirect();

        $answer = Answer::query()->where('question_id', $question->id)->firstOrFail();
        $this->assertSame(1, $question->fresh()->answers_count);

        $this->actingAs($answerer)
            ->post('/questions/'.$question->slug.'/answers/'.$answer->id.'/accept')
            ->assertForbidden();

        $this->actingAs($asker)
            ->post('/questions/'.$question->slug.'/answers/'.$answer->id.'/accept')
            ->assertRedirect();

        $this->assertTrue($answer->fresh()->is_accepted);
        $this->assertSame($answer->id, $question->fresh()->accepted_answer_id);

        $this->get($question->url())
            ->assertStatus(200)
            ->assertSee(__('qa.show.accepted'));
    }

    public function test_one_vote_per_member_and_it_can_be_changed_or_undone(): void
    {
        $author = $this->member('صاحب السؤال');
        $voter = $this->member('المصوّت');

        $question = Question::create([
            'user_id' => $author->id,
            'title' => 'سؤال للتصويت عليه',
            'slug' => 'vote-target-question',
            'body' => 'نص كافٍ للاختبار عن التصويت على الأسئلة.',
        ]);

        $this->actingAs($voter)->postJson('/votes/question/'.$question->id, ['value' => 1])
            ->assertOk()->assertJson(['value' => 1, 'count' => 1]);

        // Same value again undoes the vote.
        $this->actingAs($voter)->postJson('/votes/question/'.$question->id, ['value' => 1])
            ->assertOk()->assertJson(['value' => 0, 'count' => 0]);

        // Opposite value replaces it.
        $this->actingAs($voter)->postJson('/votes/question/'.$question->id, ['value' => -1])
            ->assertOk()->assertJson(['value' => -1, 'count' => -1]);

        $this->assertSame(-1, $question->fresh()->votes_count);

        // Nobody votes on their own post.
        $this->actingAs($author)->postJson('/votes/question/'.$question->id, ['value' => 1])
            ->assertStatus(422);
    }

    public function test_sample_accounts_cannot_vote_and_samples_carry_no_votes(): void
    {
        $question = $this->ask('seeded-vote-question', true);
        $sampleUser = $question->user;

        $this->assertTrue($sampleUser->is_seeded);
        $this->assertSame(0, $question->votes_count);

        $this->actingAs($sampleUser)->postJson('/votes/question/'.$question->id, ['value' => 1])
            ->assertStatus(422);
    }

    public function test_sitemap_carries_questions_and_batches(): void
    {
        $question = $this->ask('sitemap-question');

        $response = $this->get('/sitemap.xml')->assertStatus(200);
        $response->assertSee($question->url());
        $response->assertSee('/batches/', false);
    }
}
