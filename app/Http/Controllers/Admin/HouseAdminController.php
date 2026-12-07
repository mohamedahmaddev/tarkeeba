<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\House;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class HouseAdminController extends Controller
{
    public function index(): View
    {
        return view('admin.houses', [
            'houses' => House::query()->withCount('offers')->orderBy('name')->paginate(30),
        ]);
    }

    public function toggleVerify(House $house): RedirectResponse
    {
        $house->forceFill(['is_verified' => ! $house->is_verified])->save();

        return back()->with('status', __('site.admin.saved'));
    }

    public function destroy(House $house): RedirectResponse
    {
        $house->delete();

        return back()->with('status', __('site.admin.saved'));
    }
}
