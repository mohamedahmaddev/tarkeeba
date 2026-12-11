<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Report;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportAdminController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->string('status')->toString() ?: Report::STATUS_OPEN;

        return view('admin.reports', [
            'reports' => Report::query()
                ->with(['user', 'reportable'])
                ->when($status !== 'all', fn ($q) => $q->where('status', $status))
                ->orderByRaw("case when status = 'open' and community_action = 'escalate' then 0 else 1 end")
                ->latest()
                ->paginate(25)
                ->withQueryString(),
            'status' => $status,
        ]);
    }

    public function handle(Request $request, Report $report): RedirectResponse
    {
        $status = $request->string('status')->toString();
        abort_unless(in_array($status, ['resolved', 'dismissed', 'open'], true), 422);

        $report->forceFill([
            'status' => $status,
            'handled_by' => $request->user()->id,
            'handled_at' => now(),
        ])->save();

        return back()->with('status', __('site.admin.saved'));
    }
}
