<?php

namespace App\Http\Controllers;

use App\Data\FormulaData;
use App\Http\Requests\StoreFormulaRequest;
use App\Models\Formula;
use App\Models\Oil;
use App\Models\Unit;
use App\Repositories\Contracts\FormulaRepositoryInterface;
use App\Repositories\Contracts\ReviewRepositoryInterface;
use App\Repositories\Contracts\SectionRepositoryInterface;
use App\Services\AggregateService;
use App\Services\DuplicateGuard;
use App\Services\FormulaService;
use App\Support\Schema;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FormulaController extends Controller
{
    public function __construct(
        private readonly FormulaRepositoryInterface $formulas,
        private readonly ReviewRepositoryInterface $reviews,
        private readonly SectionRepositoryInterface $sections,
        private readonly FormulaService $service,
        private readonly DuplicateGuard $duplicates,
        private readonly AggregateService $aggregates,
    ) {}

    public function index(Request $request): View
    {
        $section = null;
        if ($slug = $request->string('section')->toString()) {
            $section = $this->sections->findBySlug($slug);
        }

        $filters = [
            'q' => $request->string('q')->toString(),
            'sort' => $request->string('sort')->toString() ?: 'newest',
            'oil_id' => $request->integer('oil_id') ?: null,
            'section_ids' => $section?->descendantIds() ?? [],
            'viewer' => $request->user(),
        ];

        return view('formulas.index', [
            'seo' => [
                'title' => __('site.seo.formulas_title'),
                'description' => __('site.seo.formulas_desc'),
            ],
            'formulas' => $this->formulas->paginate($filters),
            'filters' => $filters,
            'section' => $section,
            'sections' => $this->sections->flat(),
        ]);
    }

    public function show(Request $request, Formula $formula): View
    {
        $this->authorize('view', $formula);

        if (! $request->session()->has('formula.viewed.'.$formula->id) && $formula->isPublished()) {
            $this->service->registerView($formula);
            $request->session()->put('formula.viewed.'.$formula->id, true);
        }

        $formula->load([
            'author', 'section', 'oil',
            'batches.author', 'batches.components.unit', 'batches.components.oil', 'batches.components.offer.house',
            'batches.observations', 'batches.attributes', 'batches.sources', 'batches.revisions',
            'batches.experiments', 'sources', 'attributes',
        ]);

        $primary = $formula->primaryBatch();
        $reviews = $primary ? $this->reviews->forTarget($primary, 30) : collect();

        return view('formulas.show', [
            'formula' => $formula,
            'primary' => $primary,
            'seo' => [
                'type' => 'article',
                'title' => __('site.seo.formula_title', ['title' => $formula->title, 'author' => $formula->author?->name]),
                'description' => __('site.seo.formula_desc', [
                    'title' => $formula->title,
                    'author' => $formula->author?->name,
                    'oil' => $primary?->oilSharePercent() !== null ? rtrim(rtrim(number_format((float) $primary->oilSharePercent(), 2), '0'), '.') : '-',
                    'alcohol' => $primary?->alcohol_type ?? '-',
                    'days' => $primary?->rest_days ?? '-',
                ]),
                'jsonld' => [Schema::formula($formula, $reviews)],
            ],
            'reviews' => $reviews,
            'myReview' => $request->user() && $primary
                ? $primary->reviews()->where('user_id', $request->user()->id)->first()
                : null,
            'related' => $formula->oil ? $this->formulas->forOil($formula->oil, 4) : collect(),
            'experiment' => $formula->batches->flatMap->experiments->first(),
        ]);
    }

    public function create(Request $request): View
    {
        return view('formulas.create', [
            'sections' => $this->sections->flat(),
            'oils' => Oil::query()->published()->orderBy('name')->limit(500)->get(),
            'units' => Unit::query()->orderBy('dimension')->orderBy('to_base')->get(),
            'selectedOil' => $request->integer('oil_id') ?: null,
            'current' => null,
        ]);
    }

    public function store(StoreFormulaRequest $request): RedirectResponse
    {
        $data = FormulaData::fromRequest($request);

        $similar = $this->duplicates->similarOils((string) ($request->input('title') ?: ''));

        $formula = $this->service->create($request->user(), $data);

        $message = $formula->isPublished() ? __('site.formula.created') : __('site.formula.pending_notice');

        if ($similar->isNotEmpty()) {
            $message .= ' '.trans_choice('site.formula.duplicate_hint', $similar->count(), ['names' => $similar->take(2)->map(fn ($row) => $row['oil']->displayName())->implode(' · ')]);
        }

        return redirect()->to($formula->url())->with('status', $message);
    }

    public function edit(Request $request, Formula $formula): View
    {
        $this->authorize('update', $formula);

        $batch = $formula->batches()->with(['components.unit', 'attributes'])->first();

        return view('formulas.edit', [
            'formula' => $formula->load('batches'),
            'batch' => $batch,
            'sections' => $this->sections->flat(),
            'oils' => Oil::query()->published()->orderBy('name')->limit(500)->get(),
            'units' => Unit::query()->orderBy('dimension')->orderBy('to_base')->get(),
            'current' => $formula,
        ]);
    }

    public function update(StoreFormulaRequest $request, Formula $formula): RedirectResponse
    {
        $this->authorize('update', $formula);
        $this->service->update($formula, FormulaData::fromRequest($request));

        return redirect()->to($formula->url())->with('status', __('site.formula.updated'));
    }

    public function destroy(Request $request, Formula $formula): RedirectResponse
    {
        $this->authorize('delete', $formula);
        $this->service->delete($formula);

        return redirect()->route('formulas.index')->with('status', __('site.formula.deleted'));
    }
}
