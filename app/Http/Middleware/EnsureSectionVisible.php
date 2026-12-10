<?php

namespace App\Http\Middleware;

use App\Services\Settings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A section the admin switched off is not reachable: its index answers 404
 * instead of showing a page the nav no longer links to. Detail pages stay as
 * they are, so a link somebody already shared does not break.
 */
class EnsureSectionVisible
{
    public function __construct(private readonly Settings $settings) {}

    public function handle(Request $request, Closure $next, string $switch): Response
    {
        abort_unless($this->settings->on($switch), 404);

        return $next($request);
    }
}
