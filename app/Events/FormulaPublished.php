<?php

namespace App\Events;

use App\Models\Formula;
use Illuminate\Foundation\Events\Dispatchable;

class FormulaPublished
{
    use Dispatchable;

    public function __construct(public Formula $formula) {}
}
