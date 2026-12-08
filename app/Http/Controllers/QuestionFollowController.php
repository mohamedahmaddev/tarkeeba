<?php

namespace App\Http\Controllers;

use App\Models\Question;
use App\Models\QuestionFollow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class QuestionFollowController extends Controller
{
    public function toggle(Request $request, Question $question): RedirectResponse
    {
        $me = $request->user();

        $existing = QuestionFollow::query()
            ->where('user_id', $me->id)
            ->where('question_id', $question->id)
            ->first();

        if ($existing) {
            $existing->delete();
            $following = false;
        } else {
            QuestionFollow::query()->create(['user_id' => $me->id, 'question_id' => $question->id]);
            $following = true;
        }

        return back()->with('status', $following ? __('site.follow.question_done') : __('site.follow.question_stopped'));
    }
}
