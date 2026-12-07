<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Services\ReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReviewModerationController extends Controller
{
    public function __construct(private readonly ReviewService $reviews) {}

    public function index(Request $request): View
    {
        $status = $request->string('status')->toString() ?: 'published';

        return view('admin.reviews', [
            'reviews' => Review::query()
                ->with(['user', 'reviewable'])
                ->when(in_array($status, ['published', 'hidden'], true), fn ($q) => $q->where('status', $status))
                ->latest()
                ->paginate(25)
                ->withQueryString(),
            'status' => $status,
        ]);
    }

    public function updateStatus(Request $request, Review $review): RedirectResponse
    {
        $status = $request->string('status')->toString();
        abort_unless(in_array($status, ['published', 'hidden'], true), 422);

        $review->forceFill(['status' => $status])->save();
        $this->reviews->refreshAggregate($review->reviewable);

        return back()->with('status', __('site.admin.saved'));
    }

    public function destroy(Review $review): RedirectResponse
    {
        $this->reviews->delete($review);

        return back()->with('status', __('site.admin.saved'));
    }
}
