<?php

namespace App\Http\Controllers;

use App\Repositories\Eloquent\EloquentFormulaRepository;
use App\Repositories\Eloquent\EloquentOilRepository;
use App\Repositories\Eloquent\EloquentSectionRepository;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SectionController extends Controller
{
    public function __construct(
        private readonly EloquentSectionRepository $sections,
        private readonly EloquentFormulaRepository $formulas,
        private readonly EloquentOilRepository $oils,
    ) {}

    public function index(): View
    {
        return view('sections.index', [
            'sections' => $this->sections->tree(),
        ]);
    }

    public function show(Request $request, string $slug): View
    {
        $section = $this->sections->findBySlug($slug);
        abort_if($section === null || ! $section->is_active, 404);

        $filters = [
            'sort' => $request->string('sort')->toString() ?: 'newest',
            'q' => $request->string('q')->toString(),
        ];

        return view('sections.show', [
            'seo' => [
                'title' => __('site.seo.section_title', [
                    'name' => $section->name(),
                    'parent' => $section->parent?->name() ?? $section->name(),
                ]),
                'description' => $section->description() ?: __('site.seo.formulas_desc'),
            ],
            'section' => $section,
            'formulas' => $this->formulas->forSection($section, $filters),
            'oils' => $this->oils->forSection($section),
            'filters' => $filters,
        ]);
    }
}
