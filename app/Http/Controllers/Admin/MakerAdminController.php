<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Maker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MakerAdminController extends Controller
{
    public function index(Request $request): View
    {
        $query = trim((string) $request->query('q', ''));
        $area = (string) $request->query('area', '');

        $makers = Maker::query()
            ->when($query !== '', fn ($b) => $b->where(function ($inner) use ($query) {
                $inner->where('name', 'like', '%'.$query.'%')
                    ->orWhere('address', 'like', '%'.$query.'%');
            }))
            ->when($area !== '', fn ($b) => $b->where('area_slug', $area))
            ->orderBy('name')
            ->paginate(30)
            ->withQueryString();

        return view('admin.makers', [
            'makers' => $makers,
            'areas' => collect(config('areas')),
            'q' => $query,
            'activeArea' => $area,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $base = Str::slug($data['name']) ?: 'shop';
        $slug = $base;
        $i = 1;
        while (Maker::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.(++$i);
        }

        $sources = [];
        if (! empty($data['source_url'])) {
            $sources[] = ['label' => $data['source_label'] ?: 'مصدر', 'url' => $data['source_url']];
        } else {
            $sources[] = ['label' => 'بترشيح من صاحب الموقع', 'url' => null];
        }

        Maker::query()->create([
            'slug' => $slug,
            'name' => $data['name'],
            'kind' => 'shop',
            'area_slug' => $data['area_slug'] ?: null,
            'address' => $data['address'] ?: null,
            'bio' => $data['bio'] ?: null,
            'sources' => $sources,
            'is_seeded' => false,
            'is_verified' => (bool) ($data['is_verified'] ?? false),
        ]);

        return back()->with('status', __('site.admin.saved'));
    }

    public function update(Request $request, Maker $maker): RedirectResponse
    {
        $data = $this->validated($request);

        $maker->forceFill([
            'name' => $data['name'],
            'area_slug' => $data['area_slug'] ?: null,
            'address' => $data['address'] ?: null,
            'is_verified' => (bool) ($data['is_verified'] ?? false),
        ])->save();

        return back()->with('status', __('site.admin.saved'));
    }

    public function destroy(Maker $maker): RedirectResponse
    {
        $maker->delete();

        return back()->with('status', __('site.admin.saved'));
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'area_slug' => ['nullable', 'string', 'max:60'],
            'address' => ['nullable', 'string', 'max:160'],
            'bio' => ['nullable', 'string', 'max:600'],
            'source_url' => ['nullable', 'url', 'max:300'],
            'source_label' => ['nullable', 'string', 'max:120'],
            'is_verified' => ['nullable', 'boolean'],
        ]);
    }
}
