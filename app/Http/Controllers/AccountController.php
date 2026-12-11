<?php

namespace App\Http\Controllers;

use App\Models\Answer;
use App\Models\Comment;
use App\Models\Question;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AccountController extends Controller
{
    /**
     * A member can remove their own account. Everything they wrote goes with
     * it: their questions and the answers and comments on those questions,
     * their answers wherever they were written, and their comments. Rows tied
     * to the account by a foreign key cascade; comments are attached by type
     * and id, so they are removed here instead of being left pointing at a
     * thread that no longer exists.
     *
     * Known follow-up, recorded in docs/follow-ups.md: once real members are
     * on the site, this should anonymise the account and keep the threads
     * rather than deleting other people's answers and comments with them.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validate(['password' => ['required', 'string']]);

        $user = $request->user();

        if (! Hash::check($request->string('password')->toString(), $user->password)) {
            throw ValidationException::withMessages(['password' => 'كلمة السر مش صح.']);
        }

        $request->validate(['confirm_deletion' => ['accepted']]);

        DB::transaction(function () use ($user): void {
            $questionIds = Question::query()->where('user_id', $user->id)->pluck('id')->all();

            $answerIds = Answer::query()
                ->where('user_id', $user->id)
                ->orWhereIn('question_id', $questionIds)
                ->pluck('id')
                ->all();

            Comment::query()
                ->where(function ($query) use ($questionIds, $answerIds): void {
                    $query->where(function ($inner) use ($questionIds): void {
                        $inner->where('commentable_type', Question::class)->whereIn('commentable_id', $questionIds);
                    })->orWhere(function ($inner) use ($answerIds): void {
                        $inner->where('commentable_type', Answer::class)->whereIn('commentable_id', $answerIds);
                    });
                })
                ->delete();

            $user->delete();
        });

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->to('/')->with('status', 'اتمسح حسابك، وكل اللي كتبته اتمسح معاه.');
    }
}
