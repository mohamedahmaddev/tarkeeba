<?php

namespace App\Http\Controllers;

use App\Models\AlcoholBrand;
use App\Models\AlcoholType;
use App\Models\Question;
use App\Repositories\Contracts\ReviewRepositoryInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class AlcoholController extends Controller
{
    public function __construct(private readonly ReviewRepositoryInterface $reviews) {}

    public function index(): View
    {
        return view('alcohols.index', [
            'types' => AlcoholType::query()->orderBy('position')->get(),
            // The deploy updates the code before it runs the migrations, so for
            // a minute the table may not exist yet. An empty list beats a 500.
            'brands' => Schema::hasTable('alcohol_brands')
                ? AlcoholBrand::query()->orderBy('position')->get()
                : collect(),
            'seo' => [
                'title' => __('site.alcohol.title'),
                'description' => __('site.alcohol.intro'),
            ],
        ]);
    }

    /**
     * Resolved by hand, not by route binding: the slug column arrives with a
     * migration, and for the minute between code and migration a bound model
     * would query a column that is not there yet and 500 on a visitor.
     */
    public function brand(Request $request, string $slug): View
    {
        abort_unless(Schema::hasColumn('alcohol_brands', 'slug'), 404);

        return $this->entry($request, AlcoholBrand::query()->where('slug', $slug)->firstOrFail());
    }

    public function type(Request $request, string $slug): View
    {
        abort_unless(Schema::hasColumn('alcohol_types', 'rating_avg'), 404);

        return $this->entry($request, AlcoholType::query()->where('slug', $slug)->firstOrFail());
    }

    /**
     * One alcohol entry: what it is, what members rated it, the comments under
     * it, and the questions asked about it with their answers.
     */
    private function entry(Request $request, AlcoholBrand|AlcoholType $alcohol): View
    {
        $viewer = $request->user();

        $subjectColumn = $alcohol instanceof AlcoholBrand ? 'alcohol_brand_id' : 'alcohol_type_id';

        $questions = Schema::hasColumn('questions', $subjectColumn)
            ? Question::query()
                ->published()
                ->where($subjectColumn, $alcohol->id)
                ->with(['user.badges', 'answers.user', 'answers.comments.user'])
                ->latest()
                ->limit(20)
                ->get()
            : collect();

        return view('alcohols.show', [
            'alcohol' => $alcohol,
            'kind' => $alcohol instanceof AlcoholBrand ? 'brand' : 'type',
            'reviews' => $this->reviews->forTarget($alcohol, 20),
            'myReview' => $viewer?->id
                ? $alcohol->reviews()->where('user_id', $viewer->id)->first()
                : null,
            'comments' => $alcohol->comments()->with(['user', 'replies.user'])->get(),
            'questions' => $questions,
            'askUrl' => route('questions.create', $alcohol instanceof AlcoholBrand
                ? ['alcohol_brand' => $alcohol->slug]
                : ['alcohol_type' => $alcohol->slug]),
            'seo' => [
                'title' => $alcohol->name(),
                'description' => mb_substr(strip_tags($alcohol->summary()), 0, 155),
            ],
        ]);
    }
}
