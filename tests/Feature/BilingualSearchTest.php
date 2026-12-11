<?php

namespace Tests\Feature;

use App\Models\Oil;
use App\Models\Question;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BilingualSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_arabic_latin_and_incomplete_names_find_the_same_catalogue_entry(): void
    {
        foreach ([
            ['sauvage-fixture', 'سوفاج ديور', 'Sauvage Dior', 'sauvage', 'sauvag', 'سُوفَاج'],
            ['pink-fixture', 'بينك شوجر', 'Pink Sugar', 'pink sugar', 'pink suga', 'بينك شوجر'],
            ['imagine-fixture', 'إيماجيناشن', 'Imagination', 'imagination', 'imaginaton', 'ايماجيناشن'],
        ] as $fixture) {
            [$slug, $name, $original] = $fixture;
            $queries = array_slice($fixture, 3);
            $oil = Oil::create(['slug' => $slug, 'name' => $name, 'inspired_by' => $original, 'is_published' => true]);
            foreach ($queries as $term) {
                $this->get(route('search.index', ['q' => $term, 'type' => 'oils']))
                    ->assertOk()->assertSee($oil->url(), false);
            }
        }
    }

    public function test_question_only_results_include_arabic_title_and_latin_alias_without_empty_notice(): void
    {
        $member = User::factory()->create(['username' => 'search_fixture']);
        $question = Question::create(['user_id' => $member->id, 'title' => 'مشكلة ثبات سوفاج', 'slug' => 'search-question', 'body' => 'تفاصيل عن التعتيق.', 'status' => 'published']);
        foreach (['sauvage', 'sauvag', 'سُوفاج'] as $term) {
            $this->get(route('search.index', ['q' => $term, 'type' => 'questions']))
                ->assertOk()->assertSee($question->url(), false)->assertDontSee(__('site.search.nothing'));
        }
    }
}
