<?php

namespace App\Services;

use App\Models\Formula;
use App\Models\House;
use App\Models\Oil;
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
        return cache()->remember('site.stats', now()->addMinutes(5), fn () => [
            'formulas' => Formula::query()->published()->count(),
            'oils' => Oil::query()->published()->count(),
            'contributors' => User::query()->where('formulas_count', '>', 0)->count(),
            'reviews' => Review::query()->published()->count(),
            'houses' => House::query()->count(),
            'sections' => Section::query()->active()->count(),
        ]);
    }
}
