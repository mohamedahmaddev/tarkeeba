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

class StatsService
{
    /**
     * @return array<string, int>
     */
    public function overview(): array
    {
        // Counted live, not cached: the home page and the questions page have
        // to show the same numbers at the same moment.
        return [
            'formulas' => Formula::query()->published()->count(),
            'oils' => Oil::query()->published()->count(),
            'questions' => Question::query()->published()->count(),
            'answers' => Answer::query()->count(),
            'contributors' => User::query()->where('formulas_count', '>', 0)->count(),
            'reviews' => Review::query()->published()->count(),
            'houses' => House::query()->count(),
            'sections' => Section::query()->active()->count(),
        ];
    }
}
