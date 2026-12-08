<?php

namespace App\Http\Controllers;

use App\Models\House;
use App\Services\Slugger;
use App\Services\SpamGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use App\Support\Schema;
use Illuminate\View\View;

class HouseController extends Controller
{
    public function __construct(
        private readonly Slugger $slugger,
        private readonly SpamGuard $spam,
    ) {}

    public function index(): View
    {
        return view('houses.index', [
            'seo' => [
                'title' => __('site.seo.houses_title'),
                'description' => __('site.seo.houses_desc'),
            ],
            'houses' => House::query()->withCount('offers')->orderBy('name')->paginate(30),
        ]);
    }

    public function show(string $slug): View
    {
        $house = House::query()->where('slug', $slug)->firstOrFail();

        \App\Support\ViewCounter::hit($house, 'house');

        return view('houses.show', [
            'house' => $house,
            'seo' => [
                'type' => 'website',
                'title' => __('site.seo.house_title', ['name' => $house->displayName()]),
                'description' => __('site.seo.house_desc', ['name' => $house->displayName()]),
                'jsonld' => [Schema::organization($house)],
            ],
            'offers' => $house->offers()->with('oil')->orderByDesc('rating_avg')->paginate(30),
        ]);
    }

    public function create(): View
    {
        return view('houses.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:90'],
            'country' => ['nullable', 'string', 'max:64'],
            'website' => ['nullable', 'url', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'nickname' => ['prohibited'],
        ]);

        if ($this->spam->isHard($this->spam->inspect($request->user(), $data['name'].' '.($data['description'] ?? '')))) {
            return back()->withInput()->withErrors(['name' => __('site.errors.spam_suspected')]);
        }

        $house = House::query()->create([
            'slug' => $this->slugger->unique($data['name'], House::class),
            'name' => $data['name'],
            'country' => $data['country'] ?? null,
            'website' => $data['website'] ?? null,
            'description' => $data['description'] ?? null,
            'created_by' => $request->user()->id,
        ]);

        return redirect()->to($house->url())->with('status', __('site.house.created'));
    }
}
