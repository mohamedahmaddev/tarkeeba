<?php

namespace App\Http\Controllers\Admin;

use App\Events\FormulaPublished;
use App\Http\Controllers\Controller;
use App\Models\Formula;
use App\Services\FormulaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FormulaModerationController extends Controller
{
    public function __construct(private readonly FormulaService $formulas) {}

    public function index(Request $request): View
    {
        $status = $request->string('status')->toString() ?: 'pending';

        $formulas = Formula::query()
            ->with(['author', 'section'])
            ->when(in_array($status, ['published', 'pending', 'hidden'], true), fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.formulas', ['formulas' => $formulas, 'status' => $status]);
    }

    public function updateStatus(Request $request, Formula $formula): RedirectResponse
    {
        $status = $request->string('status')->toString();
        abort_unless(in_array($status, ['published', 'pending', 'hidden'], true), 422);

        $formula->forceFill([
            'status' => $status,
            'published_at' => $status === 'published' ? ($formula->published_at ?? now()) : $formula->published_at,
        ])->save();

        FormulaPublished::dispatch($formula);

        return back()->with('status', __('site.admin.saved'));
    }

    public function destroy(Formula $formula): RedirectResponse
    {
        $this->formulas->delete($formula);

        return back()->with('status', __('site.formula.deleted'));
    }
}
