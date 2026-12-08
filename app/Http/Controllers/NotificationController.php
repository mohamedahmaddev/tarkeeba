<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $notifications = $request->user()
            ->notifications()
            ->latest()
            ->limit(60)
            ->get();

        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return view('pages.notifications', [
            'notifications' => $notifications,
        ]);
    }

    public function clear(Request $request): RedirectResponse
    {
        $request->user()->notifications()->delete();

        return back()->with('status', __('site.notify.cleared'));
    }
}
