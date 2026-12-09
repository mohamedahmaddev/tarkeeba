<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tip;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Tips are written and edited here, so a new one goes up without a deploy.
 */
class TipAdminController extends Controller
{
    public function index(): View
    {
        return view('admin.tips', [
            'groups' => Tip::grouped(),
            'topics' => Tip::TOPICS,
            'unpublished' => Tip::query()->where('is_published', false)->orderBy('position')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Tip::query()->create($this->data($request) + ['is_published' => true]);

        return back()->with('status', __('site.admin.saved'));
    }

    public function update(Request $request, Tip $tip): RedirectResponse
    {
        $tip->fill($this->data($request))->save();

        return back()->with('status', __('site.admin.saved'));
    }

    public function destroy(Tip $tip): RedirectResponse
    {
        $tip->delete();

        return back()->with('status', __('site.admin.saved'));
    }

    /** @return array<string, mixed> */
    private function data(Request $request): array
    {
        $data = $request->validate([
            'topic' => ['required', 'string', Rule::in(array_keys(Tip::TOPICS))],
            'body' => ['required', 'string', 'min:10', 'max:400'],
            'source_url' => ['nullable', 'url', 'max:500'],
            'source_label' => ['nullable', 'string', 'max:200'],
            'position' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_published' => ['nullable', 'boolean'],
        ]);

        return [
            'topic' => $data['topic'],
            'body' => trim($data['body']),
            'source_url' => $data['source_url'] ?? null,
            'source_label' => $data['source_label'] ?? null,
            'position' => $data['position'] ?? 0,
            'is_site_knowledge' => empty($data['source_url']),
            'is_published' => (bool) ($request->boolean('is_published')),
        ];
    }
}
