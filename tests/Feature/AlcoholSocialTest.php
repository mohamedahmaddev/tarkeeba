<?php

namespace Tests\Feature;

use App\Models\AlcoholBrand;
use App\Models\Answer;
use App\Models\Comment;
use App\Models\Question;
use App\Models\Review;
use App\Models\User;
use Database\Seeders\AlcoholBrandsSeeder;
use Database\Seeders\AlcoholTypesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The social surface on an alcohol entry: a rating, comments, replies to those
 * comments, and the questions asked about that alcohol with their answers.
 */
class AlcoholSocialTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AlcoholBrandsSeeder::class);
        $this->seed(AlcoholTypesSeeder::class);
        $this->seed(\Database\Seeders\MarketAlcoholsSeeder::class);
    }

    private function member(string $name = 'عضو اختبار'): User
    {
        return User::query()->create([
            'name' => $name,
            'username' => 'social_'.str()->random(8),
            'email' => str()->random(8).'@example.test',
            'password' => bcrypt('secret-password'),
            'locale' => 'ar',
        ]);
    }

    public function test_every_alcohol_entry_has_its_own_page_with_a_rating_and_a_comment_box(): void
    {
        $brand = AlcoholBrand::query()->firstOrFail();

        $this->get($brand->url())
            ->assertOk()
            ->assertSee($brand->name_ar)
            ->assertSee(__('site.alcohol.social.no_reviews'))
            ->assertSee(__('site.alcohol.social.ask'));

        foreach (AlcoholBrand::query()->get() as $each) {
            $this->assertNotNull($each->slug);
            $this->get($each->url())->assertOk();
        }

        // The community writes يورو فارم; the site used to list يور فارم. The
        // page leads with their spelling and still says the other one.
        $farm = \App\Models\AlcoholType::query()->where('slug', 'your-farm')->firstOrFail();
        $this->get($farm->url())
            ->assertOk()
            ->assertSee('يورو فارم')
            ->assertSee('يور فارم');
    }

    public function test_a_guest_cannot_post_on_an_alcohol_page(): void
    {
        $brand = AlcoholBrand::query()->firstOrFail();

        $this->post('/comments/alcohol-brand/'.$brand->id, ['body' => 'تعليق من غير حساب'])
            ->assertRedirect('/login');
        $this->post('/reviews/alcohol-brand/'.$brand->id, ['rating' => 5, 'form_time' => time() - 5])
            ->assertRedirect('/login');

        $this->assertSame(0, Comment::query()->count());
        $this->assertSame(0, Review::query()->count());
    }

    public function test_a_member_rating_shows_on_the_alcohol_page(): void
    {
        $brand = AlcoholBrand::query()->firstOrFail();
        $member = $this->member();

        $this->actingAs($member)->post('/reviews/alcohol-brand/'.$brand->id, [
            'rating' => 4,
            'body' => 'خفيف في الرش ومش بيسيب أثر على القماش.',
            'form_time' => time() - 5,
        ])->assertRedirect();

        $brand->refresh();
        $this->assertSame(1, $brand->rating_count);
        $this->assertSame(4.0, (float) $brand->rating_avg);
        $this->assertSame(1, Review::query()->where('reviewable_type', 'alcohol-brand')->count());

        $this->get($brand->url())->assertOk()->assertSee('4.0');
    }

    public function test_a_comment_on_an_alcohol_can_be_answered_once_deep(): void
    {
        $brand = AlcoholBrand::query()->firstOrFail();
        $first = $this->member('الأول');
        $second = $this->member('التاني');
        $third = $this->member('التالت');

        $this->actingAs($first)->post('/comments/alcohol-brand/'.$brand->id, [
            'body' => 'جربته ومحتاج تخفيف أكتر.',
        ])->assertRedirect();

        $root = Comment::query()->where('commentable_type', 'alcohol-brand')->firstOrFail();
        $this->assertNull($root->parent_id);

        $this->actingAs($second)->post('/comments/alcohol-brand/'.$brand->id, [
            'body' => 'وتخففه بإيه؟',
            'parent_id' => $root->id,
        ])->assertRedirect();

        $reply = Comment::query()->where('body', 'وتخففه بإيه؟')->firstOrFail();
        $this->assertSame($root->id, (int) $reply->parent_id);

        // A reply to the reply joins the same thread instead of nesting further.
        $this->actingAs($third)->post('/comments/alcohol-brand/'.$brand->id, [
            'body' => 'بمياه مقطرة، نقطة نقطة.',
            'parent_id' => $reply->id,
        ])->assertRedirect();

        $deep = Comment::query()->where('body', 'بمياه مقطرة، نقطة نقطة.')->firstOrFail();
        $this->assertSame($root->id, (int) $deep->parent_id);

        $this->get($brand->url())
            ->assertOk()
            ->assertSee('جربته ومحتاج تخفيف أكتر.')
            ->assertSee('وتخففه بإيه؟')
            ->assertSee('بمياه مقطرة، نقطة نقطة.');
    }

    public function test_a_reply_to_an_answer_shows_under_that_answer(): void
    {
        $question = Question::query()->create([
            'user_id' => $this->member('السائل')->id,
            'title' => 'كحول بيراميدز مع الزيوت التقيلة',
            'slug' => 'alcohol-question-answer-reply',
            'body' => 'سؤال بالتفصيل الكافي للاختبار هنا ومحتاج رد عملي من اللي جربوا.',
        ]);

        $answer = Answer::query()->create([
            'question_id' => $question->id,
            'user_id' => $this->member('المجيب')->id,
            'body' => 'استخدمه 96% ومتحطش مية، التعتيق شهر.',
        ]);

        $this->actingAs($this->member('المعقّب'))->post('/comments/answer/'.$answer->id, [
            'body' => 'وشهر كفاية ولا محتاج أكتر؟',
        ])->assertRedirect();

        $this->get($question->url())
            ->assertOk()
            ->assertSee('وشهر كفاية ولا محتاج أكتر؟');
    }

    public function test_a_question_about_an_alcohol_lands_on_its_page_with_the_answer(): void
    {
        $brand = AlcoholBrand::query()->firstOrFail();
        $asker = $this->member('السائل');

        $this->actingAs($asker)
            ->post('/questions', [
                'title' => 'أخفف كحول بيراميدز بنسبة كام للزيوت التقيلة',
                'body' => 'عندي زيوت تقيلة وعايز أعرف النسبة اللي بتشتغل مع الكحول ده من غير ما يتعكر.',
                'alcohol_brand_slug' => $brand->slug,
            ])
            ->assertRedirect();

        $question = Question::query()->where('alcohol_brand_id', $brand->id)->firstOrFail();
        $this->assertSame($brand->id, (int) $question->alcohol_brand_id);

        Answer::query()->create([
            'question_id' => $question->id,
            'user_id' => $this->member('المجيب')->id,
            'body' => 'خليها 20% زيت و80% كحول وبعدها خفف على طول.',
        ]);

        $this->get($brand->url())
            ->assertOk()
            ->assertSee('أخفف كحول بيراميدز بنسبة كام للزيوت التقيلة')
            ->assertSee('خليها 20% زيت و80% كحول وبعدها خفف على طول.');

        $this->get($question->url())
            ->assertOk()
            ->assertSee(__('site.alcohol.question.about'))
            ->assertSee($brand->name_ar);
    }

    public function test_an_imported_alcohol_thread_lands_on_the_brand_page_without_a_date(): void
    {
        $this->artisan('qa:import', ['file' => base_path('database/data/qa/alcohol-a.json'), '--batch' => 'alcohol-a'])
            ->assertExitCode(0);

        $brand = AlcoholBrand::query()->where('slug', 'fylar')->firstOrFail();
        $question = Question::query()->where('alcohol_brand_id', $brand->id)->firstOrFail();

        $this->assertNull($question->published_at);

        $this->get($brand->url())
            ->assertOk()
            ->assertSee($question->title)
            ->assertSee(__('qa.show.source'))
            ->assertDontSee('نُشر');
    }

    public function test_the_one_line_answers_from_the_group_are_kept_as_they_were_said(): void
    {
        $this->artisan('qa:import', ['file' => base_path('database/data/qa/alcohol-a.json'), '--batch' => 'alcohol-a'])
            ->assertExitCode(0);

        $brand = AlcoholBrand::query()->where('slug', 'byramydz-kymykalz')->firstOrFail();
        $question = Question::query()->where('alcohol_brand_id', $brand->id)->firstOrFail();

        $bodies = $question->answers()->pluck('body')->all();

        $this->assertContains('كويس.', $bodies);
        $this->assertSame(4, count($bodies));
    }

    public function test_a_search_on_either_spelling_of_a_name_lands_on_the_alcohol_page(): void
    {
        $this->seed(\Database\Seeders\MarketAlcoholsSeeder::class);

        foreach (['يورو فارم', 'يور فارم'] as $term) {
            $page = $this->get('/search?q='.urlencode($term));
            $page->assertOk();
            $page->assertSee(route('alcohols.type', 'your-farm'), false);
        }
    }
}
