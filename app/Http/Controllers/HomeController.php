<?php

namespace App\Http\Controllers;

use App\Repositories\Eloquent\EloquentFormulaRepository;
use App\Repositories\Eloquent\EloquentOilRepository;
use App\Repositories\Eloquent\EloquentReviewRepository;
use App\Repositories\Eloquent\EloquentSectionRepository;
use App\Repositories\Eloquent\EloquentUserRepository;
use App\Models\Question;
use App\Services\StatsService;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __construct(
        private readonly EloquentFormulaRepository $formulas,
        private readonly EloquentOilRepository $oils,
        private readonly EloquentUserRepository $users,
        private readonly EloquentReviewRepository $reviews,
        private readonly EloquentSectionRepository $sections,
        private readonly StatsService $stats,
    ) {}

    public function index(): View
    {
        $locale = app()->getLocale();

        return view('home', [
            'seo' => [
                'title' => $locale === 'en' ? config('site.tagline_en') : config('site.tagline_ar'),
                'description' => $locale === 'en' ? config('site.description_en') : config('site.description_ar'),
            ],
            'featured' => $this->formulas->featured(3),
            'latest' => $this->formulas->latest(6),
            'topOils' => $this->oils->top(6),
            'contributors' => $this->users->topContributors(6),
            'recentReviews' => $this->reviews->recent(5),
            'sections' => $this->sections->tree(),
            'stats' => $this->stats->overview(),
            'questions' => Question::query()
                ->published()
                ->with(['user', 'tags'])
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->limit(4)
                ->get(),
        ]);
    }
}
