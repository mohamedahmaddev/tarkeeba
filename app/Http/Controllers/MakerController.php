<?php

namespace App\Http\Controllers;

use App\Models\Maker;
use Illuminate\View\View;

class MakerController extends Controller
{
    public function index(): View
    {
        $makers = Maker::query()
            ->withCount('reviews')
            ->orderBy('name')
            ->paginate(24);

        return view('makers.index', [
            'makers' => $makers,
            'areas' => config('areas'),
            'seo' => [
                'title' => 'صنّاع وبراندات عطور مصرية',
                'description' => 'دليل صنّاع وبراندات العطور في مصر، كل واحد بمصدره، والتقييمات من أعضاء حقيقيين.',
            ],
        ]);
    }

    public function show(string $slug): View
    {
        $maker = Maker::query()->where('slug', $slug)->firstOrFail();

        return view('makers.show', [
            'maker' => $maker,
            'reviews' => $maker->reviews()->with('user')->latest()->limit(50)->get(),
            'average' => $maker->averageRating(),
            'area' => collect(config('areas'))->firstWhere('slug', $maker->area_slug),
            'seo' => [
                'type' => 'website',
                'title' => $maker->name.' - صانع عطور مصري',
                'description' => mb_substr((string) $maker->bio, 0, 155),
            ],
        ]);
    }
}
