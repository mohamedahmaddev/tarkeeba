<?php

namespace App\Listeners;

use App\Events\FormulaPublished;
use App\Services\ReputationService;

class RefreshFormulaAuthorReputation
{
    public function __construct(private readonly ReputationService $reputation) {}

    public function handle(FormulaPublished $event): void
    {
        if ($event->formula->author) {
            $this->reputation->recalculate($event->formula->author);
        }
    }
}
