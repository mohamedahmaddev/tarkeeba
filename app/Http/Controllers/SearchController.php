<?php

namespace App\Http\Controllers;

use App\Repositories\Contracts\SectionRepositoryInterface;
use App\Services\SearchService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function __construct(
        private readonly SearchService $search,
        private readonly SectionRepositoryInterface $sections,
    ) {}

    public function index(Request $request): View
    {
        $term = $request->string('q')->toString();
        $type = $request->string('type')->toString() ?: null;
        $sectionSlug = $request->string('section')->toString();
        $section = $sectionSlug !== '' ? $this->sections->findBySlug($sectionSlug) : null;

        return view('search.index', [
            'seo' => [
                'title' => __('site.search.title'),
                'description' => __('site.search.placeholder'),
                'noindex' => true,
            ],
            'results' => $this->search->run($term, $type, $section),
            'type' => $type,
            'sections' => $this->sections->flat(),
            'sectionSlug' => $sectionSlug,
        ]);
    }
}
