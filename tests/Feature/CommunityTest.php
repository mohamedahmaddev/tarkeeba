<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Formula;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommunityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_public_pages_load(): void
    {
        foreach (['/', '/formulas', '/oils', '/people', '/search?q=oud', '/experiments', '/sitemap.xml'] as $url) {
            $this->get($url)->assertStatus(200);
        }
    }

    public function test_batch_page_loads_and_shows_components(): void
    {
        $batch = Batch::query()->firstOrFail();

        $this->get($batch->url())
            ->assertStatus(200)
            ->assertSee($batch->formula->title);
    }

    public function test_guest_cannot_publish(): void
    {
        $this->post('/formulas', [])->assertRedirect('/login');
    }

    public function test_member_can_publish_an_experiment_with_units(): void
    {
        $user = User::query()->create([
            'name' => 'مستخدم اختبار',
            'username' => 'tester_'.str()->random(6),
            'email' => str()->random(8).'@example.test',
            'password' => bcrypt('secret-password'),
            'locale' => 'ar',
        ]);

        $response = $this->actingAs($user)->post('/formulas', [
            'title' => 'تجربة اختبار 20%',
            'summary' => 'خلطة اختبار',
            'language' => 'ar',
            'batch_label' => 'المحاولة الأولى',
            'alcohol_type' => 'إيثانول 96%',
            'components' => [
                ['role' => 'oil', 'name' => 'Indian Oud', 'amount_value' => 4, 'unit' => 'g'],
                ['role' => 'alcohol', 'name' => 'إيثانول', 'amount_value' => 16, 'unit' => 'ml'],
            ],
            'attributes' => [
                ['key' => 'water_bath', 'value' => 'نعم', 'group' => 'process'],
            ],
            'form_time' => time() - 5,
        ]);

        $response->assertSessionHasNoErrors();
        $formula = Formula::query()->where('title', 'تجربة اختبار 20%')->firstOrFail();
        $response->assertRedirect($formula->url());

        $batch = $formula->batches()->firstOrFail();
        $this->assertSame(2, $batch->components()->count());
        $this->assertNotNull($batch->components()->where('role', 'oil')->first()->percent_derived);
        $this->assertSame('water_bath', $batch->attributes()->first()->key);
    }

    public function test_one_rating_per_member_and_seeded_ratings_do_not_count(): void
    {
        $batch = Batch::query()->where('is_seeded', false)->firstOrFail();
        $voter = User::query()->create([
            'name' => 'مقيّم اختبار',
            'username' => 'voter_'.str()->random(6),
            'email' => str()->random(8).'@example.test',
            'password' => bcrypt('secret-password'),
            'locale' => 'ar',
        ]);

        $this->actingAs($voter)->post("/reviews/batch/{$batch->id}", [
            'rating' => 5,
            'body' => 'جربتها وطلعت حلوة',
            'form_time' => time() - 5,
        ])->assertRedirect();

        $this->actingAs($voter)->post("/reviews/batch/{$batch->id}", [
            'rating' => 3,
            'body' => 'بعد التجربة التانية',
            'form_time' => time() - 5,
        ])->assertRedirect();

        $this->assertSame(1, Review::query()->where('reviewable_type', 'batch')->where('reviewable_id', $batch->id)->where('user_id', $voter->id)->count());

        $batch->refresh();
        $this->assertSame(1, $batch->rating_count);
        $this->assertSame(3.0, (float) $batch->rating_avg);
    }

    public function test_observation_can_be_added_later(): void
    {
        $batch = Batch::query()->where('is_seeded', false)->firstOrFail();

        $this->actingAs($batch->author)->post("/formulas/{$batch->formula->slug}/batches/{$batch->slug}/observations", [
            'observed_at' => now()->toDateString(),
            'longevity_hours' => 7,
            'projection' => 4,
            'verdict' => 'بعد شهر الريحة اتظبطت',
        ])->assertRedirect();

        $this->assertDatabaseHas('observations', ['batch_id' => $batch->id, 'longevity_hours' => 7]);
    }
}
