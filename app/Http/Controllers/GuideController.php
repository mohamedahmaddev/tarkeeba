<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class GuideController extends Controller
{
    public function troubleshooting(): View
    {
        return view('guide.troubleshooting', [
            'seo' => [
                'title' => __('guide.troubleshooting.title'),
                'description' => __('guide.troubleshooting.lead'),
            ],
        ]);
    }
}
