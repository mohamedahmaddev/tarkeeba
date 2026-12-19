<?php

namespace Tests\Feature;

use App\Models\Formula;
use App\Models\Question;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A search box that only matches exact letters is the complaint behind this
 * file: one wrong or missing letter used to return «لا نتائج مطابقة» even
 * though the thread was right there.
 */
class SearchTypoToleranceTest extends TestCase
{
    use RefreshDatabase;

    private function member(): User
    {
        return User::factory()->create(['username' => 'typo_'.str()->random(6)]);
    }

    public function test_a_question_found_by_a_wrong_letter_after_the_exact_search_misses(): void
    {
        $member = $this->member();

        $question = Question::create([
            'user_id' => $member->id,
            'title' => 'التعتيق بيطوّل ثبات العطر في الزجاجة',
            'slug' => 'typo-question',
            'body' => 'سايب العطر شهرين ومش عارف ده بيزوّد الثبات ولا لأ.',
            'status' => 'published',
        ]);

        $this->get(route('search.index', ['q' => 'التعتيئ', 'type' => 'questions']))
            ->assertOk()
            ->assertSee($question->url(), false)
            ->assertDontSee(__('site.search.nothing'));
    }

    public function test_a_formula_found_by_a_missing_letter(): void
    {
        $member = $this->member();

        $formula = Formula::create([
            'slug' => 'typo-formula',
            'title' => 'تركيبة عود كمبودي',
            'author_id' => $member->id,
            'status' => 'published',
            'published_at' => now(),
        ]);

        $this->get(route('search.index', ['q' => 'كمبودي', 'type' => 'formulas']))
            ->assertOk()
            ->assertSee($formula->url(), false);
    }

    public function test_the_questions_page_also_forgives_a_wrong_letter(): void
    {
        $member = $this->member();

        $question = Question::create([
            'user_id' => $member->id,
            'title' => 'الفوحان مش زي الثبات: الفرق بيحل نص الأسئلة',
            'slug' => 'typo-questions-page',
            'body' => 'الناس بتخلط بين الفوحان والثبات، وده بيخلي الوصفة تطلع غلط.',
            'status' => 'published',
        ]);

        $this->get(route('questions.index', ['q' => 'الفوحان']))
            ->assertOk()
            ->assertSee($question->url(), false);
    }

    public function test_a_word_with_no_relation_still_says_nothing_matched(): void
    {
        $member = $this->member();

        Question::create([
            'user_id' => $member->id,
            'title' => 'سؤال عن الكحول',
            'slug' => 'typo-nothing',
            'body' => 'سؤال عادى عن الكحول والتعتيق.',
            'status' => 'published',
        ]);

        $this->get(route('search.index', ['q' => 'زززززز']))
            ->assertOk()
            ->assertSee(__('site.search.nothing'));
    }
}
