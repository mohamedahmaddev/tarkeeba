<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Settings;
use App\Support\SiteSwitches;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function __construct(private readonly Settings $settings) {}

    public function index(): View
    {
        $values = $this->settings->values();
        $groups = [];

        foreach (SiteSwitches::groups() as $title => $switches) {
            $groups[$title] = collect($switches)->map(fn (array $definition, string $key) => [
                'key' => $key,
                'label' => $definition['label'],
                'on' => $values[$key] ?? $definition['default'],
                'default' => $definition['default'],
            ])->values();
        }

        return view('admin.settings', ['groups' => $groups]);
    }

    public function update(Request $request): RedirectResponse
    {
        foreach (array_keys(SiteSwitches::all()) as $key) {
            $this->settings->set($key, $request->boolean($key));
        }

        return redirect()->route('admin.settings.index')->with('status', 'اتحفظ.');
    }
}
