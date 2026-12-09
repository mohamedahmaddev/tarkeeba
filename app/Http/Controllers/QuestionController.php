<?php

namespace App\Http\Controllers;

use App\Models\AlcoholBrand;
use App\Models\AlcoholType;
use App\Models\Formula;
use App\Models\Question;
use App\Models\Tag;
use App\Services\BadgeService;
use App\Services\QuestionDuplicates;
use App\Services\ReputationService;
use App\Services\Slugger;
use App\Services\TagService;
use App\Services\VoteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class QuestionController extends Controller
{
    public function __construct(
        private readonly Slugger $slugger,
        private readonly TagService $tags,
        private readonly ReputationService $reputation,
        private readonly BadgeService $badges,
        private readonly VoteService $votes,
        private readonly QuestionDuplicates $duplicates,
    ) {}

    public function index(Request $request): View
    {
        $sort = $request->string('sort')->toString() ?: 'newest';
        $tagSlug = $request->string('tag')->toString();
        $term = trim($request->string('q')->toString());

        $query = Question::query()->published()->with(['user.badges', 'tags']);

        if ($tagSlug !== '') {
            $query->whereHas('tags', fn ($tag) => $tag->where('slug', $tagSlug));
        }

        if ($term !== '') {
            $like = '%'.mb_strtolower($term).'%';
            $query->where(function ($inner) use ($like) {
                $inner->whereRaw('lower(title) like ?', [$like])
                    ->orWhereRaw('lower(body) like ?', [$like]);
            });
        }

        match ($sort) {
            'votes' => $query->orderByDesc('votes_count')->orderByDesc('created_at'),
            'active' => $query->orderByDesc('last_activity_at'),
            'unanswered' => $query->where('answers_count', 0)->orderByDesc('created_at'),
            default => $query->orderByDesc('created_at'),
        };

        return view('questions.index', [
            'questions' => $query->paginate(30)->withQueryString(),
            'sort' => $sort,
            'term' => $term,
            'activeTag' => $tagSlug !== '' ? Tag::query()->where('slug', $tagSlug)->first() : null,
            'tags' => Tag::query()->orderByDesc('questions_count')->limit(24)->get(),
            'stats' => [
                'questions' => Question::query()->published()->count(),
                'answers' => DB::table('answers')->count(),
                'answered' => Question::query()->published()->where('answers_count', '>', 0)->count(),
            ],
            'seo' => [
                'title' => __('qa.index.title'),
                'description' => __('qa.index.lead'),
            ],
        ]);
    }

    public function show(Request $request, Question $question): View
    {
        abort_unless($question->status === 'published', 404);

        if (! $request->session()->has('question.viewed.'.$question->id)) {
            $question->increment('views');
            $request->session()->put('question.viewed.'.$question->id, true);
        }

        $question->load(['user.badges', 'tags', 'formula', 'alcoholBrand', 'alcoholType', 'comments.user', 'comments.replies.user', 'duplicateOf', 'acceptedFormula']);

        $allAnswers = $question->orderedAnswers();
        $answers = $allAnswers->where('is_safety', false)->values();
        $safetyAnswers = $allAnswers->where('is_safety', true)->values();
        $viewer = $request->user();

        $related = Question::query()
            ->published()
            ->whereKeyNot($question->id)
            ->whereHas('tags', fn ($tag) => $tag->whereIn('tags.id', $question->tags->pluck('id')))
            ->orderByDesc('votes_count')
            ->limit(5)
            ->get();

        return view('questions.show', [
            'question' => $question,
            'answers' => $answers,
            'safetyAnswers' => $safetyAnswers,
            'related' => $related,
            'myQuestionVote' => $this->votes->myVote($viewer, $question),
            'myAnswerVotes' => $answers->mapWithKeys(fn ($answer) => [$answer->id => $this->votes->myVote($viewer, $answer)]),
            'canAccept' => $viewer && ((int) $viewer->id === (int) $question->user_id || $viewer->isAdmin()),
            'canClose' => $viewer && ((int) $viewer->id === (int) $question->user_id || $viewer->isAdmin()),
            'duplicateCandidates' => $question->isDuplicate() ? collect() : $this->duplicates->forQuestion($question),
            'seo' => [
                'type' => 'article',
                'title' => $question->title,
                'description' => $question->excerpt(155),
                'jsonld' => [[
                    '@context' => 'https://schema.org',
                    '@type' => 'QAPage',
                    'mainEntity' => [
                        '@type' => 'Question',
                        'name' => $question->title,
                        'text' => $question->excerpt(400),
                        'dateCreated' => $question->created_at?->toIso8601String(),
                        'author' => ['@type' => 'Person', 'name' => $question->user?->name],
                        'answerCount' => $answers->count(),
                        'upvoteCount' => $question->votes_count,
                        'acceptedAnswer' => ($accepted = $answers->firstWhere('is_accepted', true)) ? [
                            '@type' => 'Answer',
                            'text' => $accepted->excerpt(600),
                            'dateCreated' => $accepted->created_at?->toIso8601String(),
                            'upvoteCount' => $accepted->votes_count,
                            'author' => ['@type' => 'Person', 'name' => $accepted->user?->name],
                        ] : null,
                        'suggestedAnswer' => $answers->where('is_accepted', false)->take(5)->map(fn ($answer) => [
                            '@type' => 'Answer',
                            'text' => $answer->excerpt(400),
                            'dateCreated' => $answer->created_at?->toIso8601String(),
                            'upvoteCount' => $answer->votes_count,
                            'author' => ['@type' => 'Person', 'name' => $answer->user?->name],
                        ])->values()->all(),
                    ],
                ]],
            ],
        ]);
    }

    public function create(Request $request): View
    {
        return view('questions.create', [
            'formula' => $request->string('formula')->toString() !== ''
                ? Formula::query()->where('slug', $request->string('formula')->toString())->first()
                : null,
            'alcoholBrand' => $request->string('alcohol_brand')->toString() !== ''
                ? AlcoholBrand::query()->where('slug', $request->string('alcohol_brand')->toString())->first()
                : null,
            'alcoholType' => $request->string('alcohol_type')->toString() !== ''
                ? AlcoholType::query()->where('slug', $request->string('alcohol_type')->toString())->first()
                : null,
            'codeName' => $request->string('code')->toString() ?: null,
            'seo' => ['title' => __('qa.form.title'), 'noindex' => true],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $user = $request->user();

        // The same ten questions come back in different words. Before a new
        // thread is opened, the asker sees the ones already here and can say
        // their question is different.
        if (! $request->boolean('confirm_unique')) {
            $nearDuplicates = $this->duplicates->forTitle($data['title']);

            if ($nearDuplicates->isNotEmpty()) {
                // Plain values, not models: the list is shown on the next
                // request and must survive whatever session driver the host
                // uses without carrying Eloquent objects across it.
                $list = $nearDuplicates->map(fn (array $row) => [
                    'url' => $row['question']->url(),
                    'title' => $row['question']->title,
                    'answers_count' => (int) $row['question']->answers_count,
                ])->all();

                return redirect()
                    ->route('questions.create')
                    ->withInput()
                    ->with('near_duplicates', $list);
            }
        }

        $question = DB::transaction(function () use ($data, $user) {
            $question = Question::create([
                'user_id' => $user->id,
                'title' => $data['title'],
                'slug' => $this->slugger->unique($data['title'], Question::class),
                'body' => $data['body'],
                'formula_id' => $data['formula_id'] ?? null,
                'alcohol_brand_id' => $data['alcohol_brand_id'] ?? null,
                'alcohol_type_id' => $data['alcohol_type_id'] ?? null,
                'details' => $data['details'] ?: null,
                'last_activity_at' => now(),
            ]);

            $question->tags()->sync($this->tags->resolve($data['tags'] ?? [])->pluck('id')->all());

            return $question;
        });

        $this->tags->refreshCounts();
        $this->reputation->recalculate($user);
        $this->badges->evaluate($user);

        return redirect()->route('questions.show', $question->slug)->with('status', __('qa.flash.question_created'));
    }

    public function edit(Request $request, Question $question): View
    {
        $this->authorizeAuthor($request, $question);

        return view('questions.edit', [
            'question' => $question->load('tags'),
            'seo' => ['title' => __('qa.form.edit_title'), 'noindex' => true],
        ]);
    }

    public function update(Request $request, Question $question): RedirectResponse
    {
        $this->authorizeAuthor($request, $question);
        $data = $this->validated($request);

        $question->update([
            'title' => $data['title'],
            'body' => $data['body'],
            'formula_id' => $data['formula_id'] ?? null,
            'details' => $data['details'] ?: null,
        ]);

        $question->tags()->sync($this->tags->resolve($data['tags'] ?? [])->pluck('id')->all());
        $this->tags->refreshCounts();

        return redirect()->route('questions.show', $question->slug)->with('status', __('qa.flash.question_updated'));
    }

    public function destroy(Request $request, Question $question): RedirectResponse
    {
        $this->authorizeAuthor($request, $question);

        $question->delete();
        $this->tags->refreshCounts();
        $this->reputation->recalculate($request->user());

        return redirect()->route('questions.index')->with('status', __('qa.flash.question_deleted'));
    }

    public function markDuplicate(Request $request, Question $question): RedirectResponse
    {
        $this->authorizeAuthor($request, $question);

        $data = $request->validate([
            'canonical' => ['required', 'string'],
        ]);

        $canonical = Question::query()
            ->published()
            ->where('slug', $data['canonical'])
            ->whereKeyNot($question->id)
            ->first();

        if (! $canonical || $canonical->isDuplicate()) {
            return redirect()
                ->route('questions.show', $question->slug)
                ->withErrors(['canonical' => __('qa.duplicate.bad_canonical')]);
        }

        $question->forceFill(['duplicate_of_id' => $canonical->id])->save();

        return redirect()
            ->route('questions.show', $question->slug)
            ->with('status', __('qa.flash.marked_duplicate'));
    }

    public function unmarkDuplicate(Request $request, Question $question): RedirectResponse
    {
        $this->authorizeAuthor($request, $question);

        $question->forceFill(['duplicate_of_id' => null])->save();

        return redirect()
            ->route('questions.show', $question->slug)
            ->with('status', __('qa.flash.unmarked_duplicate'));
    }

    private function authorizeAuthor(Request $request, Question $question): void
    {
        $user = $request->user();
        abort_unless($user && ((int) $user->id === (int) $question->user_id || $user->isAdmin()), 403);
    }

    /**
     * @return array{title:string,body:string,tags?:array<int,string>,formula_id?:int|null,details:array<string,string|int>}
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'min:10', 'max:180'],
            'body' => ['required', 'string', 'min:20', 'max:20000'],
            'tags' => ['array', 'max:5'],
            'tags.*' => ['string', 'max:40'],
            'formula_slug' => ['nullable', 'string'],
            'alcohol_brand_slug' => ['nullable', 'string'],
            'alcohol_type_slug' => ['nullable', 'string'],
            'detail_oil' => ['nullable', 'string', 'max:120'],
            'detail_house' => ['nullable', 'string', 'max:120'],
            'detail_code' => ['nullable', 'string', 'max:120'],
            'detail_alcohol' => ['nullable', 'string', 'max:120'],
            'detail_alcohol_strength' => ['nullable', 'string', 'max:120'],
            'detail_ratio' => ['nullable', 'string', 'max:120'],
            'detail_aging_days' => ['nullable', 'integer', 'min:0', 'max:3650'],
            'detail_storage' => ['nullable', 'string', 'max:120'],
            'detail_outcome' => ['nullable', 'string', 'max:1000'],
        ]);

        if (! empty($data['formula_slug'])) {
            $data['formula_id'] = Formula::query()->where('slug', $data['formula_slug'])->value('id');
        }

        if (! empty($data['alcohol_brand_slug'])) {
            $data['alcohol_brand_id'] = AlcoholBrand::query()->where('slug', $data['alcohol_brand_slug'])->value('id');
        }

        if (! empty($data['alcohol_type_slug'])) {
            $data['alcohol_type_id'] = AlcoholType::query()->where('slug', $data['alcohol_type_slug'])->value('id');
        }

        unset($data['formula_slug'], $data['alcohol_brand_slug'], $data['alcohol_type_slug']);

        $details = [];

        foreach ([
            'oil', 'house', 'code', 'alcohol', 'alcohol_strength',
            'ratio', 'aging_days', 'storage', 'outcome',
        ] as $key) {
            $value = $data['detail_'.$key] ?? null;
            unset($data['detail_'.$key]);

            if ($value !== null && $value !== '') {
                $details[$key] = $value;
            }
        }

        $data['details'] = $details;

        return $data;
    }
}
