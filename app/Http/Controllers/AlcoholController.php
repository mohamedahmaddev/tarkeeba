<?php

namespace App\Http\Controllers;

use App\Models\AlcoholBrand;
use App\Models\AlcoholType;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class AlcoholController extends Controller
{
    public function index(): View
    {
        return view('alcohols.index', [
            'types' => AlcoholType::query()->orderBy('position')->get(),
            // The deploy updates the code before it runs the migrations, so for
            // a minute the table may not exist yet. An empty list beats a 500.
            'brands' => Schema::hasTable('alcohol_brands')
                ? AlcoholBrand::query()->orderBy('position')->get()
                : collect(),
            'seo' => [
                'title' => __('site.alcohol.title'),
                'description' => __('site.alcohol.intro'),
            ],
        ]);
    }
}
