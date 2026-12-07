<?php

namespace App\Http\Controllers;

use App\Data\FormulaData;
use App\Http\Requests\StoreFormulaRequest;
use App\Models\Formula;
use App\Models\Oil;
use App\Repositories\Contracts\FormulaRepositoryInterface;
use App\Repositories\Contracts\ReviewRepositoryInterface;
use App\Repositories\Contracts\SectionRepositoryInterface;
use App\Services\FormulaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use App\Support\Schema;
use Illuminate\View\View;

class FormulaController extends Controller
{
    public function __construct(
        private readonly FormulaRepositoryInterface $formulas,
        private readonly ReviewRepositoryInterface $reviews,
        private readonly SectionRepositoryInterface $sections,
        private readonly FormulaService $service,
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

        $reviews = $this->reviews->forTarget($formula, 30);

        return view('formulas.show', [
            'formula' => $formula,
            'seo' => [
                'type' => 'article',
                'title' => __('site.seo.formula_title', ['title' => $formula->title, 'author' => $formula->author?->name]),
                'description' => __('site.seo.formula_desc', [
                    'title' => $formula->title,
                    'author' => $formula->author?->name,
                    'oil' => $formula->oil_percent !== null ? rtrim(rtrim(number_format($formula->oil_percent, 2), '0'), '.') : '-',
                    'alcohol' => $formula->alcohol_type ? __('site.alcohol_types.'.$formula->alcohol_type) : '-',
                    'days' => $formula->maceration_days ?? '-',
                ]),
                'jsonld' => [Schema::formula($formula, $reviews)],
            ],
            'reviews' => $reviews,
            'myReview' => $request->user()?->id
                ? $formula->reviews()->where('user_id', $request->user()->id)->first()
                : null,
            'related' => $formula->oil ? $this->formulas->forOil($formula->oil, 4) : collect(),
        ]);
    }

    public function create(Request $request): View
    {
        return view('formulas.create', [
            'sections' => $this->sections->flat(),
            'oils' => Oil::query()->published()->orderBy('name')->limit(500)->get(),
            'selectedOil' => $request->integer('oil_id') ?: null,
        ]);
    }

    public function store(StoreFormulaRequest $request): RedirectResponse
    {
        $formula = $this->service->create($request->user(), FormulaData::fromRequest($request));

        return redirect()->to($formula->url())->with(
            'status',
            $formula->isPublished() ? __('site.formula.created') : __('site.formula.pending_notice'),
        );
    }

    public function edit(Request $request, Formula $formula): View
    {
        $this->authorize('update', $formula);

        return view('formulas.edit', [
            'formula' => $formula->load('ingredients'),
            'sections' => $this->sections->flat(),
            'oils' => Oil::query()->published()->orderBy('name')->limit(500)->get(),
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
