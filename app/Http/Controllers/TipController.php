<?php

namespace App\Http\Controllers;

use App\Models\Tip;
use Illuminate\View\View;

class TipController extends Controller
{
    public function index(): View
    {
        $groups = Tip::grouped();

        return view('tips.index', [
            'groups' => $groups,
            'total' => array_sum(array_map(fn ($group) => $group->count(), $groups)),
            'seo' => [
                'title' => __('site.tips.title'),
                'description' => __('site.tips.intro'),
            ],
        ]);
    }
}
