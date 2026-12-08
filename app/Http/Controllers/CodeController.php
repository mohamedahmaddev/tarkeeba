<?php

namespace App\Http\Controllers;

use App\Models\House;
use App\Models\PerfumeCode;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CodeController extends Controller
{
    public function index(Request $request): View
    {
        $houseSlug = trim($request->string('house')->toString());

        $codes = PerfumeCode::query()
            ->with(['matches.house'])
            ->orderBy('position')
            ->get();

        $activeHouse = null;

        if ($houseSlug !== '') {
            $activeHouse = House::query()->where('slug', $houseSlug)->first();

            if ($activeHouse) {
                $codes = $codes->filter(
                    fn (PerfumeCode $code) => $code->matches->contains(
                        fn ($match) => (int) $match->house_id === (int) $activeHouse->id
                    )
                )->values();
            }
        }

        $answered = $codes->reject(fn (PerfumeCode $code) => $code->isOpen());
        $open = $codes->filter(fn (PerfumeCode $code) => $code->isOpen())->values();

        return view('codes.index', [
            'answered' => $answered,
            'open' => $open,
            'activeHouse' => $activeHouse,
            'houses' => House::query()
                ->whereHas('codeMatches')
                ->withCount('codeMatches')
                ->orderByDesc('code_matches_count')
                ->limit(14)
                ->get(),
            'seo' => [
                'title' => __('codes.title'),
                'description' => __('codes.lead'),
            ],
        ]);
    }

    public function show(PerfumeCode $code): View
    {
        $code->load(['matches.house']);

        return view('codes.show', [
            'code' => $code,
            'related' => PerfumeCode::query()
                ->whereKeyNot($code->id)
                ->where('evidence', $code->evidence)
                ->orderBy('position')
                ->limit(6)
                ->get(),
            'seo' => [
                'title' => $code->name().' — '.__('codes.title'),
                'description' => $code->note_ar ?: __('codes.lead'),
            ],
        ]);
    }
}
