<?php

namespace App\Http\Controllers;

use App\Models\Question;
use App\Services\DuplicateBallots;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class DuplicateBallotController extends Controller
{
    public function store(Request $request, Question $question, DuplicateBallots $votes): RedirectResponse
    {
        abort_unless($votes->allowed($request->user(), $question), 403);
        $data = $request->validate(['action' => ['required', 'in:close,reopen'], 'canonical' => ['required_if:action,close', 'nullable', 'string', 'max:200']]);
        $canonical = $data['canonical'] ?? null;
        if (is_string($canonical) && preg_match('~^https?://~i', $canonical)) {
            $appHost = parse_url(config('app.url'), PHP_URL_HOST);
            $path = parse_url($canonical, PHP_URL_PATH);
            abort_unless(parse_url($canonical, PHP_URL_HOST) === $appHost && is_string($path)
                && preg_match('~^/(?:en/)?questions/([^/]+)/?$~', $path, $parts), 422);
            $canonical = rawurldecode($parts[1]);
        }
        $changed = $votes->cast($request->user(), $question, $data['action'], $canonical);

        return redirect($question->url())->with('status', __($changed ? ($data['action'] === 'close' ? 'qa.flash.marked_duplicate' : 'qa.flash.unmarked_duplicate') : 'site.duplicate_ballots.recorded'));
    }
}
