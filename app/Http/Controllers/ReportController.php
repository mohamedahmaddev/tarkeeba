<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReportRequest;
use App\Models\Answer;
use App\Models\Question;
use App\Models\Report;
use App\Support\ReviewTarget;
use App\Services\Settings;
use Illuminate\Http\RedirectResponse;

class ReportController extends Controller
{
    public function store(StoreReportRequest $request, string $type, string $id, Settings $settings): RedirectResponse
    {
        if (in_array($type, ['question', 'answer'], true)) {
            abort_unless($settings->on('report_button'), 404);
        }

        $target = ReviewTarget::resolve($type, $id);
        if ($target instanceof Question) {
            abort_unless($target->status === 'published', 404);
        } elseif ($target instanceof Answer) {
            abort_unless($target->question?->status === 'published', 404);
        }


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
