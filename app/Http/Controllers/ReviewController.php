<?php

namespace App\Http\Controllers;

use App\Data\ReviewData;
use App\Http\Requests\StoreReviewRequest;
use App\Models\Review;
use App\Services\ReviewService;
use App\Support\ReviewTarget;
use Illuminate\Http\RedirectResponse;

class ReviewController extends Controller
{
    public function __construct(private readonly ReviewService $reviews) {}

    public function store(StoreReviewRequest $request, string $type, string $id): RedirectResponse
    {
        $target = ReviewTarget::resolve($type, $id);
        $this->reviews->post($request->user(), $target, ReviewData::fromRequest($request));

        return back()->with('status', __('site.review.posted'));
    }

    public function destroy(Review $review): RedirectResponse
    {
        $this->authorize('delete', $review);
        $this->reviews->delete($review);

        return back()->with('status', __('site.review.deleted'));
    }
}
