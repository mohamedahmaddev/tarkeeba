<?php

namespace App\Http\Controllers;

use App\Models\Follow;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class FollowController extends Controller
{
    public function toggle(Request $request, User $user): JsonResponse|RedirectResponse
    {
        $me = $request->user();

        if ($me->id === $user->id) {
            if ($request->wantsJson()) {
                return response()->json(['following' => false, 'error' => __('site.follow.self')], 422);
            }

            return back()->withErrors(['follow' => __('site.follow.self')]);
        }

        $existing = Follow::query()
            ->where('follower_id', $me->id)
            ->where('followed_id', $user->id)
            ->first();

        if ($existing) {
            $existing->delete();
            $following = false;
        } else {
            Follow::query()->create(['follower_id' => $me->id, 'followed_id' => $user->id]);
            $following = true;
        }

        if ($request->wantsJson()) {
            return response()->json(['following' => $following]);
        }

        return back()->with('status', $following ? __('site.follow.done') : __('site.follow.stopped'));
    }
}
