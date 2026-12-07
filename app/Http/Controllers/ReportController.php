<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReportRequest;
use App\Models\Report;
use App\Support\ReviewTarget;
use Illuminate\Http\RedirectResponse;

class ReportController extends Controller
{
    public function store(StoreReportRequest $request, string $type, string $id): RedirectResponse
    {
        $target = ReviewTarget::resolve($type, $id);

        Report::query()->create([
            'user_id' => $request->user()->id,
            'reportable_type' => $target->getMorphClass(),
            'reportable_id' => $target->getKey(),
            'reason' => $request->validated('reason'),
            'details' => $request->validated('details'),
        ]);

        return back()->with('status', __('site.report.sent'));
    }
}
