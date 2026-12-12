<?php

namespace App\Http\Controllers;

use App\Data\OilData;
use App\Http\Requests\StoreOfferRequest;
use App\Http\Requests\StoreOilRequest;
use App\Models\House;
use App\Models\Oil;
use App\Repositories\Eloquent\EloquentFormulaRepository;
use App\Repositories\Eloquent\EloquentOilRepository;
use App\Repositories\Eloquent\EloquentReviewRepository;
use App\Repositories\Eloquent\EloquentSectionRepository;
use App\Services\OilService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use App\Support\Schema;
use Illuminate\View\View;

class OilController extends Controller
{
    public function __construct(
        private readonly EloquentOilRepository $oils,
        private readonly EloquentReviewRepository $reviews,
        private readonly EloquentFormulaRepository $formulas,
        private readonly EloquentSectionRepository $sections,
        private readonly OilService $service,
    ) {}

    public function index(Request $request): View
    {
        $sectionSlug = $request->string('section')->toString();
        $section = $sectionSlug !== '' ? $this->sections->findBySlug($sectionSlug) : null;
        abort_if($sectionSlug !== '' && (! $section || ! $section->is_active), 404);

        $filters = [
            'q' => $request->string('q')->toString(),
            'family' => $request->string('family')->toString(),
            'section_ids' => $section?->descendantIds() ?? [],
            'scope' => $request->string('scope')->toString(),
            'sort' => $request->string('sort')->toString() ?: 'popular',
        ];

        return view('oils.index', [
            'seo' => [
                'title' => __('site.seo.oils_title'),
                'description' => __('site.seo.oils_desc'),
            ],
            'oils' => $this->oils->paginate($filters),
            'filters' => $filters,
            'section' => $section,
            'families' => Oil::query()->published()->whereNotNull('family')->distinct()->orderBy('family')->pluck('family'),
            'aliases' => \App\Support\OilAliases::expand($filters['q']),
        ]);
    }

    public function show(Request $request, string $slug): View
    {
        $oil = $this->oils->findBySlug($slug);
        abort_if($oil === null || ! $oil->is_published, 404);

        \App\Support\ViewCounter::hit($oil, 'oil');

        $reviews = $this->reviews->forTarget($oil, 20);

        return view('oils.show', [
            'oil' => $oil,
            'seo' => [
                'type' => 'product',
                'title' => __('site.seo.oil_title', ['name' => $oil->displayName()]),
                'description' => __('site.seo.oil_desc', [
                    'name' => $oil->displayName(),
                    'family' => $oil->family ?: __('site.oil.one'),
                    'count' => $oil->offers->count(),
                    'formulas' => $oil->formulas()->published()->count(),
                ]),
                'jsonld' => [Schema::product($oil, $reviews)],
            ],
            'reviews' => $reviews,
            'formulas' => $this->formulas->forOil($oil, 6),
            'houses' => House::query()->orderBy('name')->get(),
            'sameFamily' => $oil->family
                ? Oil::query()->published()
                    ->where('family', $oil->family)
                    ->whereKeyNot($oil->id)
                    ->orderByDesc('offers_count')
                    ->orderBy('name')
                    ->limit(18)
                    ->get()
                    ->unique('name')
                    ->take(6)
                : collect(),
            'myReview' => $request->user()?->id
                ? $oil->reviews()->where('user_id', $request->user()->id)->first()
                : null,
        ]);
    }

    public function create(): View
    {
        return view('oils.create', [
            'sections' => $this->sections->flat(),
        ]);
    }

    public function store(StoreOilRequest $request): RedirectResponse
    {
        $oil = $this->service->create($request->user(), OilData::fromRequest($request));

        return redirect()->to($oil->url())->with('status', __('site.oil.created'));
    }

    public function storeOffer(StoreOfferRequest $request, string $slug): RedirectResponse
    {
        $oil = Oil::query()->where('slug', $slug)->firstOrFail();
        $this->service->addOffer($request->user(), $oil, $request->validated());

        return redirect()->to($oil->url())->with('status', __('site.oil.offer_created'));
    }
}
