<?php

namespace App\Http\Controllers;

use App\Models\Report;
use App\Services\CommunityReview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class CommunityReviewController extends Controller
{
    public function index(Request $request, CommunityReview $review): View
    {
        abort_unless($review->allowed($request->user()), 403);

        $flags = $review->pendingFor($request->user())
            ->select(['id', 'reportable_type', 'reportable_id', 'reason'])
            ->with(['reportable' => fn ($morph) => $morph->morphWith([\App\Models\Answer::class => ['question']])])
            ->oldest()->paginate(20);

        return view('community-review.index', compact('flags'));
    }

    public function store(Request $request, Report $report, CommunityReview $review): RedirectResponse
    {
        abort_unless($review->allowed($request->user()), 403);
        $choice = $request->validate(['recommendation' => ['required', 'in:escalate,keep']])['recommendation'];
        $query = $review->pendingFor($request->user())->whereKey($report->id);
        abort_unless((clone $query)->exists(), 404);

        $updated = $query->update([
            'community_action' => $choice,
            'community_reviewer_id' => $request->user()->id,
            'community_reviewed_at' => now(),
            'updated_at' => now(),
        ]);
        abort_unless($updated === 1, 409);

        return redirect()->route('community-review.index')->with('status', __('site.community_review.recorded'));
    }
}
