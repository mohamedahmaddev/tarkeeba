<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AttributeDefinition;
use App\Services\AttributeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AttributeAdminController extends Controller
{
    public function __construct(private readonly AttributeService $attributes) {}

    public function index(): View
    {
        $definitions = AttributeDefinition::query()->orderByDesc('usage_count')->orderBy('key')->get();

        return view('admin.attributes', [
            'definitions' => $definitions->map(fn (AttributeDefinition $definition) => [
                'definition' => $definition,
                'usage' => $this->attributes->usageCount($definition),
            ]),
        ]);
    }

    public function promote(Request $request, AttributeDefinition $definition): RedirectResponse
    {
        $data = $request->validate([
            'label_ar' => ['required', 'string', 'max:120'],
            'label_en' => ['required', 'string', 'max:120'],
            'unit' => ['nullable', 'string', 'max:40'],
        ]);

        $this->attributes->promote($definition, $request->user(), $data['label_ar'], $data['label_en'], $data['unit'] ?? null);

        return redirect()->route('admin.attributes.index')->with('status', __('site.admin.attribute_promoted'));
    }
}
