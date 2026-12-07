<?php

namespace App\Http\Controllers;

use App\Repositories\Contracts\FormulaRepositoryInterface;
use App\Repositories\Contracts\OilRepositoryInterface;
use App\Repositories\Contracts\ReviewRepositoryInterface;
use App\Repositories\Contracts\SectionRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Models\Question;
use App\Services\StatsService;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __construct(
        private readonly FormulaRepositoryInterface $formulas,
        private readonly OilRepositoryInterface $oils,
        private readonly UserRepositoryInterface $users,
        private readonly ReviewRepositoryInterface $reviews,
        private readonly SectionRepositoryInterface $sections,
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
