<?php

namespace Tests\Feature;

use App\Models\Answer;
use App\Models\Formula;
use App\Models\Oil;
use App\Models\Question;
use App\Models\User;
use App\Repositories\Contracts\OilRepositoryInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuestionFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function member(string $name = 'عضو اختبار'): User
    {
        return User::query()->create([
            'name' => $name,
            'username' => 'flow_'.str()->random(8),
            'email' => str()->random(8).'@example.test',
            'password' => bcrypt('secret-password'),
            'locale' => 'ar',
        ]);
    }

    private function question(User $user, string $title, string $slug, array $attributes = []): Question
    {
        return Question::create($attributes + [
            'user_id' => $user->id,
            'title' => $title,
            'slug' => $slug,
            'body' => 'نص السؤال بالتفصيل الكافي للاختبار هنا.',
        ]);
    }

    public function test_ask_form_keeps_the_mix_variables_and_the_page_shows_them(): void
    {
        $user = $this->member();

        $this->actingAs($user)->get(route('questions.create'))
            ->assertStatus(200)
            ->assertSee('name="detail_oil"', false)
            ->assertSee('name="detail_aging_days"', false);

        $this->actingAs($user)->post('/questions', [
            'title' => 'جود فاير بيت مين أقرب للاصلي؟',
            'body' => 'جربت أكتر من بيت وكل مرة النتيجة بعيدة عن الأصلي، عايز أعرف مين أقرب.',
            'detail_oil' => 'جود فاير',
            'detail_house' => 'لوزي',
            'detail_code' => 'GF-20',
            'detail_alcohol' => 'إيثانول',
            'detail_alcohol_strength' => '95%',
            'detail_ratio' => '20/100',
            'detail_aging_days' => 21,
            'detail_storage' => 'مكان بارد بعيد عن الشمس',
            'detail_outcome' => 'ثبات حلو ومفيش فواحان',
        ])->assertRedirect();

        $question = Question::query()->where('user_id', $user->id)->firstOrFail();

        $this->assertSame('لوزي', $question->detail('house'));
        $this->assertSame('21', $question->detail('aging_days'));

        $this->get($question->url())
            ->assertStatus(200)
            ->assertSee('لوزي')
            ->assertSee('20/100')
            ->assertSee('ثبات حلو ومفيش فواحان');
    }

    public function test_a_repeat_question_is_shown_before_it_is_published(): void
    {
        $asker = $this->member('السائل');
        $this->question($asker, 'جود فاير بيت مين أقرب للاصلي', 'good-fire-original');

        $author = $this->member('سائل تاني');

        $this->actingAs($author)->post('/questions', [
            'title' => 'جود فاير بيت مين أقرب للاصلي؟',
            'body' => 'جربت أكتر من بيت وكل مرة النتيجة بعيدة عن الأصلي، عايز أعرف مين أقرب.',
        ])->assertRedirect(route('questions.create'))
            ->assertSessionHas('near_duplicates');

        $this->assertSame(1, Question::query()->count());

        // The asker must actually see the threads they are repeating.
        $this->actingAs($author)->get(route('questions.create'))
            ->assertStatus(200)
            ->assertSee(__('qa.duplicate.near_title'))
            ->assertSee('جود فاير بيت مين أقرب للاصلي')
            ->assertSee(__('qa.duplicate.publish_anyway'));

        $this->actingAs($author)->post('/questions', [
            'title' => 'جود فاير بيت مين أقرب للاصلي؟',
            'body' => 'جربت أكتر من بيت وكل مرة النتيجة بعيدة عن الأصلي، عايز أعرف مين أقرب.',
            'confirm_unique' => 1,
        ])->assertRedirect();

        $this->assertSame(2, Question::query()->count());
    }

    public function test_owner_can_close_a_repeat_and_answering_stops(): void
    {
        $owner = $this->member('صاحب السؤال');
        $canonical = $this->question($owner, 'أقرب بيت لجود فاير', 'canonical-good-fire');
        $repeat = $this->question($owner, 'جود فاير تاني', 'repeat-good-fire');

        $this->actingAs($owner)
            ->post(route('questions.duplicate', $repeat->slug), ['canonical' => $canonical->slug])
            ->assertRedirect();

        $this->assertSame($canonical->id, (int) $repeat->fresh()->duplicate_of_id);

        $this->get($repeat->url())
            ->assertStatus(200)
            ->assertSee(__('qa.duplicate.notice'))
            ->assertSee($canonical->title);

        $answerer = $this->member('مجيب');
        $this->actingAs($answerer)->post('/questions/'.$repeat->slug.'/answers', [
            'body' => 'جرب لوزي بنسبة عشرين في المية وسيبه عشرين يوم.',
        ])->assertRedirect();

        $this->assertSame(0, Answer::query()->where('question_id', $repeat->id)->count());

        $this->actingAs($owner)
            ->delete(route('questions.unduplicate', $repeat->slug))
            ->assertRedirect();

        $this->assertNull($repeat->fresh()->duplicate_of_id);
    }

    public function test_a_stranger_cannot_close_a_repeat(): void
    {
        $owner = $this->member('صاحب السؤال');
        $stranger = $this->member('غريب');
        $canonical = $this->question($owner, 'أقرب بيت لجود فاير', 'canonical-two');
        $repeat = $this->question($owner, 'جود فاير تاني', 'repeat-two');

        $this->actingAs($stranger)
            ->post(route('questions.duplicate', $repeat->slug), ['canonical' => $canonical->slug])
            ->assertStatus(403);

        $this->assertNull($repeat->fresh()->duplicate_of_id);
    }

    public function test_accepting_an_answer_keeps_the_formula_that_worked(): void
    {
        $asker = $this->member('السائل');
        $answerer = $this->member('المجيب');
        $question = $this->question($asker, 'إزاي أثبت نسبة العنبر', 'accept-formula-question');

        $formula = Formula::query()->published()->first();

        if (! $formula) {
            $this->markTestSkipped('No published formula to attach.');
        }

        $answer = $question->answers()->create([
            'user_id' => $answerer->id,
            'body' => 'جرب النسبة دي وسيبها عشرين يوم قبل ما تستخدمها.',
            'formula_id' => $formula->id,
        ]);

        $this->actingAs($asker)
            ->post('/questions/'.$question->slug.'/answers/'.$answer->id.'/accept')
            ->assertRedirect();

        $this->assertSame($formula->id, (int) $question->fresh()->accepted_formula_id);

        $this->get($question->url())
            ->assertStatus(200)
            ->assertSee(__('qa.show.accepted'))
            ->assertSee($formula->title);
    }

    public function test_latin_search_reaches_arabic_named_oils(): void
    {
        Oil::query()->create([
            'slug' => 'test-indian-oud',
            'name' => 'عود هندي تجريبي',
            'name_en' => 'Indian Oud',
            'is_published' => true,
        ]);
        Oil::query()->create([
            'slug' => 'test-white-musk',
            'name' => 'مسك أبيض تجريبي',
            'name_en' => null,
            'is_published' => true,
        ]);

        $oils = app(OilRepositoryInterface::class);

        $oud = $oils->paginate(['q' => 'oud'], 10);
        $this->assertGreaterThan(0, $oud->total());
        $this->assertTrue($oud->getCollection()->contains(fn (Oil $oil) => str_contains($oil->name, 'عود')));

        $musk = $oils->paginate(['q' => 'musk'], 10);
        $this->assertGreaterThan(0, $musk->total());
        $this->assertTrue($musk->getCollection()->contains(fn (Oil $oil) => str_contains($oil->name, 'مسك')));

        $this->get('/search?q=oud')->assertStatus(200)->assertSee('عود');
    }

    public function test_one_shared_word_in_a_short_title_is_not_offered_as_a_duplicate(): void
    {
        $asker = $this->member('السائل');
        // Two real words in the new title, one of them shared: that is half
        // the title, which used to be enough to offer a duplicate.
        $this->question($asker, 'جودفاير مسك', 'short-title-canonical');

        $author = $this->member('سائل تاني');

        $this->actingAs($author)->post('/questions', [
            'title' => 'جودفاير خالص',
            'body' => 'سؤال قصير عن الجودفاير لوحده، مش عن المسك.',
        ])->assertSessionMissing('near_duplicates');

        $this->assertSame(2, Question::query()->count());
    }

    public function test_an_old_thread_is_still_offered_as_a_duplicate(): void
    {
        $asker = $this->member('السائل');
        $old = $this->question($asker, 'جود فاير بيت مين الأصلي', 'old-canonical');
        $old->forceFill(['last_activity_at' => now()->subYears(2)])->save();

        // More recent activity than the old thread, so a recency window would
        // have pushed the real answer out of view.
        $rows = [];
        for ($i = 1; $i <= 401; $i++) {
            $rows[] = [
                'user_id' => $asker->id,
                'title' => 'سؤال متأخر رقم '.$i,
                'slug' => 'filler-'.$i,
                'body' => 'نص السؤال بالتفصيل الكافي للاختبار هنا.',
                'status' => 'published',
                'last_activity_at' => now()->subDay(),
                'created_at' => now()->subDay(),
                'updated_at' => now()->subDay(),
            ];
        }

        foreach (array_chunk($rows, 100) as $chunk) {
            \Illuminate\Support\Facades\DB::table('questions')->insert($chunk);
        }

        $author = $this->member('سائل تاني');

        $this->actingAs($author)->post('/questions', [
            'title' => 'جود فاير بيت مين الأصلي',
            'body' => 'نفس السؤال القديم بالظبط، عايز أعرف لو فيه إجابة محدثة.',
        ])->assertRedirect(route('questions.create'))
            ->assertSessionHas('near_duplicates');
    }
}
