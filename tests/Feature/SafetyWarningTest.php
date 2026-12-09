<?php

namespace Tests\Feature;

use App\Models\Question;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Methanol is toxic and absorbs through skin, so the site never publishes
 * advice for using it and says so everywhere a member can name a solvent.
 */
class SafetyWarningTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_alcohols_page_states_which_solvents_are_allowed(): void
    {
        $this->seed(\Database\Seeders\AlcoholTypesSeeder::class);

        $this->get('/alcohols')->assertOk()->assertSee(__('site.alcohol.safety_line'));
    }

    public function test_the_ask_form_and_the_answer_form_warn_about_methanol(): void
    {
        $this->artisan('qa:import', ['file' => base_path('database/data/qa/safety-solvents.json'), '--batch' => 'safety-solvents'])
            ->assertExitCode(0);

        $user = User::factory()->create(['username' => 'safety_'.str()->random(8)]);
        $question = Question::query()->where('status', 'published')->firstOrFail();

        $this->actingAs($user)->get('/questions/create/new')
            ->assertOk()
            ->assertSee(__('qa.safety.form_warning'));

        $this->actingAs($user)->get($question->url())
            ->assertOk()
            ->assertSee(__('qa.safety.form_warning'));
    }

    public function test_the_methanol_question_carries_our_safety_answer_and_none_of_the_thread_advice(): void
    {
        $this->artisan('qa:import', ['file' => base_path('database/data/qa/safety-solvents.json'), '--batch' => 'safety-solvents'])
            ->assertExitCode(0);

        $question = Question::query()->where('title', 'like', '%الإيثانول والميثانول%')->firstOrFail();
        $safety = $question->answers()->where('is_safety', true)->firstOrFail();

        $this->assertNull($safety->source_url);
        $this->assertSame('site-original', $safety->licence);
        $this->assertSame(1, $question->answers()->count(), 'the thread replies were dropped, only the safety answer is left');

        $page = $this->get($question->url());
        $page->assertOk();
        $page->assertSee(__('qa.safety.heading'));
        $page->assertSee(__('qa.safety.byline'));
        $page->assertSee('الميثانول (روح النار) سام', false);
        $page->assertDontSee('من غير ما يلمس الجسم', false);
        $page->assertDontSee('الميثانول أفضل', false);
        $page->assertDontSee('يرش على الهدوم', false);
        $page->assertDontSee(__('qa.show.no_answers'));
    }

    public function test_the_shipped_methanol_record_keeps_no_member_replies(): void
    {
        $corpus = json_decode(file_get_contents(base_path('database/data/qa/safety-solvents.json')), true);

        $record = collect($corpus['records'])->first(
            fn ($row) => rtrim($row['source_url'], '/') === 'https://www.facebook.com/groups/658672759525736/posts/1167002552026085'
        );

        $this->assertNotNull($record, 'the methanol record is still in the batch');
        $this->assertSame([], $record['answers']);
        $this->assertStringContainsString('سام', $record['safety_answer']);
    }
}
