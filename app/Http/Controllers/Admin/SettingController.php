<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public const SWITCHES = [
        'views_oils' => 'عدد المشاهدات في صفحة الزيت',
        'views_houses' => 'عدد المشاهدات في صفحة بيت العطور',
        'views_makers' => 'عدد المشاهدات في صفحة المحل',
    ];

    public function index(): View
    {
        return view('admin.settings', [
            'switches' => collect(self::SWITCHES)->map(fn ($label, $key) => [
                'key' => $key,
                'label' => $label,
                'on' => Setting::flag($key),
            ])->values(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        foreach (array_keys(self::SWITCHES) as $key) {
            Setting::setFlag($key, $request->boolean($key));
        }

        return redirect()->route('admin.settings.index')->with('status', 'اتحفظ.');
    }
}
