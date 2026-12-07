<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * /en/... is a real, shareable English URL: it remembers English in the
 * session and forwards to the same page with ?lang=en, which the hreflang
 * tags also use.
 */
class EnglishPathController extends Controller
{
    public function __invoke(Request $request, string $path = ''): RedirectResponse
    {
        abort_unless(in_array('en', SetLocale::SUPPORTED, true), 404);

        $request->session()->put('locale', 'en');

        $target = '/'.ltrim($path, '/');
        $target .= str_contains($target, '?') ? '&' : '?';
        $target .= 'lang=en';

        return redirect($target, 302);
    }
}
