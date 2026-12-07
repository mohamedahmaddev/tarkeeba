<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Section;
use App\Repositories\Contracts\SectionRepositoryInterface;
use App\Services\Slugger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SectionAdminController extends Controller
{
    public function __construct(
        private readonly SectionRepositoryInterface $sections,
        private readonly Slugger $slugger,
    ) {}

    public function index(): View
    {
        return view('admin.sections', [
            'sections' => $this->sections->tree(),
            'all' => $this->sections->flat(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name_ar' => ['required', 'string', 'max:80'],
            'name_en' => ['required', 'string', 'max:80'],
            'parent_id' => ['nullable', 'integer', 'exists:sections,id'],
            'description_ar' => ['nullable', 'string', 'max:500'],
            'description_en' => ['nullable', 'string', 'max:500'],
            'icon' => ['nullable', 'string', 'max:8'],
            'position' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        Section::query()->create([
            'slug' => $this->slugger->unique($data['name_en'], Section::class),
            'name_ar' => $data['name_ar'],
            'name_en' => $data['name_en'],
            'parent_id' => $data['parent_id'] ?? null,
            'description_ar' => $data['description_ar'] ?? null,
            'description_en' => $data['description_en'] ?? null,
            'icon' => $data['icon'] ?? null,
            'position' => $data['position'] ?? 0,
            'is_active' => true,
        ]);

        return back()->with('status', __('site.admin.saved'));
    }

    public function update(Request $request, Section $section): RedirectResponse
    {
        $data = $request->validate([
            'name_ar' => ['required', 'string', 'max:80'],
            'name_en' => ['required', 'string', 'max:80'],
            'parent_id' => ['nullable', 'integer', 'exists:sections,id'],
            'icon' => ['nullable', 'string', 'max:8'],
            'position' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        if (($data['parent_id'] ?? null) === $section->id) {
            $data['parent_id'] = null;
        }

        $section->fill($data + ['is_active' => $request->boolean('is_active')])->save();

        return back()->with('status', __('site.admin.saved'));
    }

    public function destroy(Section $section): RedirectResponse
    {
        $section->delete();

        return back()->with('status', __('site.admin.saved'));
    }
}
