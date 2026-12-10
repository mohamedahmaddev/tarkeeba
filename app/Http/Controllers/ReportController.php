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

        // One member, one open report per item: a second press is the same
        // complaint, not a new one, and the queue should not fill with it.
        $alreadyOpen = Report::query()
            ->where('user_id', $request->user()->id)
            ->where('reportable_type', $target->getMorphClass())
            ->where('reportable_id', $target->getKey())
            ->where('status', Report::STATUS_OPEN)
            ->exists();

        if (! $alreadyOpen) {
            Report::query()->create([
                'user_id' => $request->user()->id,
                'reportable_type' => $target->getMorphClass(),
                'reportable_id' => $target->getKey(),
                'reason' => $request->validated('reason'),
                'details' => $request->validated('details'),
            ]);
        }

        return back()->with('status', __('site.report.thanks'));
    }
}
