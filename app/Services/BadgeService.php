<?php

namespace App\Services;

use App\Models\Answer;
use App\Models\Badge;
use App\Models\Formula;
use App\Models\Question;
use App\Models\User;

/**
 * Badges are earned from counts that already exist, never handed out to fill
 * a page. Sample accounts are skipped so their badges never read as real.
 */
class BadgeService
{
    public const DEFINITIONS = [
        ['slug' => 'first_question', 'name_ar' => 'أول سؤال', 'name_en' => 'First question', 'description_ar' => 'سأل أول سؤال على المنصة', 'description_en' => 'Asked their first question', 'icon' => 'question', 'tier' => 'bronze', 'threshold' => 1],
        ['slug' => 'first_answer', 'name_ar' => 'أول إجابة', 'name_en' => 'First answer', 'description_ar' => 'كتب أول إجابة', 'description_en' => 'Wrote their first answer', 'icon' => 'answer', 'tier' => 'bronze', 'threshold' => 1],
        ['slug' => 'accepted_answer', 'name_ar' => 'إجابة معتمدة', 'name_en' => 'Accepted answer', 'description_ar' => 'إجابته حلّت سؤال حد', 'description_en' => 'Their answer solved someone’s question', 'icon' => 'check', 'tier' => 'silver', 'threshold' => 1],
        ['slug' => 'five_answers', 'name_ar' => 'خمس إجابات', 'name_en' => 'Five answers', 'description_ar' => 'كتب خمس إجابات', 'description_en' => 'Wrote five answers', 'icon' => 'answer', 'tier' => 'silver', 'threshold' => 5],
        ['slug' => 'upvoted_ten', 'name_ar' => 'عشر نقاط ثقة', 'name_en' => 'Ten points of trust', 'description_ar' => 'جمع عشر نقاط تصويت على منشوراته', 'description_en' => 'Earned ten vote points on their posts', 'icon' => 'up', 'tier' => 'silver', 'threshold' => 10],
        ['slug' => 'formula_author', 'name_ar' => 'ناشر تركيبة', 'name_en' => 'Formula author', 'description_ar' => 'نشر تركيبة كاملة بالنسب', 'description_en' => 'Published a full formula with ratios', 'icon' => 'flask', 'tier' => 'bronze', 'threshold' => 1],
        ['slug' => 'lab_observer', 'name_ar' => 'مراقب معملي', 'name_en' => 'Lab observer', 'description_ar' => 'سجّل خمس ملاحظات على دُفعاته', 'description_en' => 'Recorded five observations on their batches', 'icon' => 'eye', 'tier' => 'gold', 'threshold' => 5],
    ];

    public function ensureDefinitions(): void
    {
        foreach (self::DEFINITIONS as $definition) {
            Badge::query()->updateOrCreate(['slug' => $definition['slug']], $definition);
        }
    }

    public function evaluate(User $user): void
    {
        if ($user->is_seeded) {
            return;
        }

        $counts = [
            'first_question' => Question::query()->where('user_id', $user->id)->count(),
            'first_answer' => Answer::query()->where('user_id', $user->id)->count(),
            'accepted_answer' => Answer::query()->where('user_id', $user->id)->where('is_accepted', true)->count(),
            'five_answers' => Answer::query()->where('user_id', $user->id)->count(),
            'upvoted_ten' => (int) Question::query()->where('user_id', $user->id)->sum('votes_count')
                + (int) Answer::query()->where('user_id', $user->id)->sum('votes_count'),
            'formula_author' => Formula::query()->where('author_id', $user->id)->where('status', Formula::STATUS_PUBLISHED)->count(),
            'lab_observer' => $user->observations()->where('is_seeded', false)->count(),
        ];

        foreach (self::DEFINITIONS as $definition) {
            $count = $counts[$definition['slug']] ?? 0;
            if ($count < $definition['threshold']) {
                continue;
            }

            $badge = Badge::query()->where('slug', $definition['slug'])->first();
            if (! $badge) {
                continue;
            }

            $user->badges()->syncWithoutDetaching([$badge->id => ['awarded_at' => now()]]);
        }
    }
}
