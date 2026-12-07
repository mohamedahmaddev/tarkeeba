<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserAdminController extends Controller
{
    public function index(Request $request): View
    {
        $term = trim($request->string('q')->toString());
        $like = '%'.mb_strtolower($term).'%';

        return view('admin.users', [
            'users' => User::query()
                ->when($term !== '', fn ($q) => $q->whereRaw('lower(name) like ?', [$like])
                    ->orWhereRaw('lower(username) like ?', [$like])
                    ->orWhereRaw('lower(email) like ?', [$like]))
                ->orderByDesc('created_at')
                ->paginate(25)
                ->withQueryString(),
            'term' => $term,
        ]);
    }

    public function ban(Request $request, User $user): RedirectResponse
    {
        abort_if($user->id === $request->user()->id, 422, 'You cannot ban yourself.');

        $reason = $request->string('reason')->limit(160)->toString() ?: null;

        $user->forceFill(['banned_at' => now(), 'ban_reason' => $reason])->save();

        return back()->with('status', __('site.admin.saved'));
    }

    public function unban(User $user): RedirectResponse
    {
        $user->forceFill(['banned_at' => null, 'ban_reason' => null])->save();

        return back()->with('status', __('site.admin.saved'));
    }
}
