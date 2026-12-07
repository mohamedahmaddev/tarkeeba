<?php

namespace App\Listeners;

use App\Events\ReviewPosted;
use App\Models\Formula;
use App\Services\ReputationService;

class RefreshReviewReputation
{
    public function __construct(private readonly ReputationService $reputation) {}

    public function handle(ReviewPosted $event): void
    {
        $target = $event->review->reviewable;

        if ($target instanceof Formula && $target->author) {
            $this->reputation->recalculate($target->author);
        }
    }
}
