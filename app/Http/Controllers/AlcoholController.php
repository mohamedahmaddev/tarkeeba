<?php

namespace App\Http\Controllers;

use App\Models\AlcoholBrand;
use App\Models\AlcoholType;
use Illuminate\View\View;

class AlcoholController extends Controller
{
    public function index(): View
    {
        return view('alcohols.index', [
            'types' => AlcoholType::query()->orderBy('position')->get(),
            'brands' => AlcoholBrand::query()->orderBy('position')->get(),
            'seo' => [
                'title' => __('site.alcohol.title'),
                'description' => __('site.alcohol.intro'),
            ],
        ]);
    }
}
