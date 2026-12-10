<?php

namespace App\Http\Controllers;

use App\Models\House;
use Illuminate\View\View;

class TraderController extends Controller
{
    public function index(): View
    {
        $traders = House::query()
            ->whereIn('kind', [House::KIND_SUPPLIER, House::KIND_SHOP])
            ->withCount('offers')
            ->orderByDesc('is_verified')
            ->orderBy('name')
            ->get();

        return view('traders.index', [
            'seo' => [
                'title' => __('site.seo.traders_title'),
                'description' => __('site.seo.traders_desc'),
            ],
            'suppliers' => $traders->where('kind', House::KIND_SUPPLIER)->values(),
            'shops' => $traders->where('kind', House::KIND_SHOP)->values(),
        ]);
    }
}
