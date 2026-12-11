<?php

namespace App\Http\Controllers;

use App\Models\Answer;
use App\Models\Question;
use App\Models\User;
use App\Repositories\Eloquent\EloquentFormulaRepository;
use App\Repositories\Eloquent\EloquentReviewRepository;
use App\Repositories\Eloquent\EloquentUserRepository;
use App\Support\Schema;
use Illuminate\View\View;

class PersonController extends Controller
{
    public function __construct(
        private readonly EloquentUserRepository $users,
        private readonly EloquentFormulaRepository $formulas,
        private readonly EloquentReviewRepository $reviews,
    ) {}

    public function index(): View
    {
        return view('people.index', [
            'seo' => [
                'title' => __('site.seo.people_title'),
                'description' => __('site.seo.people_desc'),
            ],
            'contributors' => $this->users->topContributors(30),
        ]);
    }

    public function show(User $user): View
    {
        abort_if($user->isBanned(), 404);

        $user->loadCount(['followers', 'following', 'formulas as published_formulas_count' => fn ($query) => $query->published()]);

        return view('people.show', [
            'person' => $user,
            'seo' => [
                'type' => 'profile',
                'title' => __('site.seo.person_title', ['name' => $user->name]),
                'description' => __('site.seo.person_desc', [
                    'name' => $user->name,
                    'formulas' => $user->published_formulas_count,
                    'rep' => $user->reputation,
                    'rating' => number_format((float) $user->rating_avg, 1),
                ]),
                'jsonld' => [Schema::person($user)],
            ],
            'formulas' => $this->formulas->forAuthor($user),
            'questions' => Question::query()
                ->where('user_id', $user->id)
                ->orderByDesc('last_activity_at')
                ->limit(10)
                ->get(),
            'answers' => Answer::query()
                ->where('user_id', $user->id)
                ->with('question')
                ->latest()
                ->limit(10)
                ->get(),
            'received' => $this->reviews->receivedBy($user, 10),
        ]);
    }
}
