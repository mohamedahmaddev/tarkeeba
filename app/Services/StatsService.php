<?php

namespace App\Services;

use App\Models\Answer;
use App\Models\Formula;
use App\Models\House;
use App\Models\Oil;
use App\Models\Question;
use App\Models\Review;
use App\Models\Section;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

class StatsService
{
    /**
     * @return array<string, int>
     */
    public function overview(): array
    {
        // Cached briefly. These counts are aggregates over the whole catalogue
        // and were being recomputed on every request, which is where the home
        // page's slow first byte came from. Sixty seconds keeps the home page
        // and the questions page showing the same numbers in practice while
        // taking the aggregate cost off the request path.
        return Cache::remember('stats.overview', now()->addSeconds(60), fn (): array => [
            'formulas' => Formula::query()->published()->count(),
            'oils' => Oil::query()->published()->count(),
            'questions' => Question::query()->published()->count(),
            'answers' => Answer::query()->count(),
            'contributors' => User::query()->where('formulas_count', '>', 0)->count(),
            'reviews' => Review::query()->published()->count(),
            'houses' => House::query()->count(),
            'sections' => Section::query()->active()->count(),
        ]);
    }

    public function forget(): void
    {
        Cache::forget('stats.overview');
    }
}
