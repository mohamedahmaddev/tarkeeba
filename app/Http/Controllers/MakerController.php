<?php

namespace App\Http\Controllers;

use App\Models\Maker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MakerController extends Controller
{
    public function index(Request $request): View
    {
        $query = trim((string) $request->query('q', ''));
        $areaSlug = (string) $request->query('area', '');

        $makers = Maker::query()
            ->withCount('reviews')
            ->when($query !== '', function ($builder) use ($query) {
                $builder->where(function ($inner) use ($query) {
                    $inner->where('name', 'like', '%'.$query.'%')
                        ->orWhere('name_en', 'like', '%'.$query.'%')
                        ->orWhere('known_for', 'like', '%'.$query.'%');
                });
            })
            ->when($areaSlug !== '', function ($builder) use ($areaSlug) {
                if ($areaSlug === 'online') {
                    $builder->whereNull('area_slug');
                } else {
                    $builder->where('area_slug', $areaSlug);
                }
            })
            ->orderBy('name')
            ->paginate(24)
            ->withQueryString();

        $areas = collect(config('areas'))->map(function (array $area) {
            $area['makers_count'] = Maker::query()->where('area_slug', $area['slug'])->count();

            return $area;
        });

        $onlineCount = Maker::query()->whereNull('area_slug')->count();

        return view('makers.index', [
            'makers' => $makers,
            'areas' => $areas,
            'onlineCount' => $onlineCount,
            'q' => $query,
            'activeArea' => $areaSlug,
            'seo' => [
                'title' => 'محلات وتجار العطور في مصر',
                'description' => 'دليل محلات وتجار العطور والزيوت الخام في الجامع الأحمر والعتبة والحسين والأزهر، كل محل بمصدره.',
            ],
        ]);
    }

    public function show(string $slug): View
    {
        $maker = Maker::query()->where('slug', $slug)->firstOrFail();

        \App\Support\ViewCounter::hit($maker, 'maker');

        return view('makers.show', [
            'maker' => $maker,
            'reviews' => $maker->reviews()->with('user')->latest()->limit(50)->get(),
            'average' => $maker->averageRating(),
            'area' => collect(config('areas'))->firstWhere('slug', $maker->area_slug),
            'seo' => [
                'type' => 'website',
                'title' => $maker->name.' - محل عطور في مصر',
                'description' => mb_substr((string) $maker->bio, 0, 155),
            ],
        ]);
    }

    public function review(Request $request, string $slug): RedirectResponse
    {
        $maker = Maker::query()->where('slug', $slug)->firstOrFail();

        $data = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'body' => ['nullable', 'string', 'max:1200'],
        ]);

        $maker->reviews()->updateOrCreate(
            ['user_id' => $request->user()->id],
            ['rating' => $data['rating'], 'body' => $data['body'] ?? null],
        );

        return redirect()->to($maker->url())->with('status', 'اتسجل تقييمك.');
    }

    public function deleteReview(Request $request, string $slug): RedirectResponse
    {
        $maker = Maker::query()->where('slug', $slug)->firstOrFail();

        $maker->reviews()->where('user_id', $request->user()->id)->delete();

        return redirect()->to($maker->url())->with('status', 'اتشال تقييمك.');
    }
}
