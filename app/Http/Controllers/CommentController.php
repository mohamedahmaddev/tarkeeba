<?php

namespace App\Http\Controllers;

use App\Models\Answer;
use App\Models\Comment;
use App\Models\Question;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function store(Request $request, string $type, int $id): RedirectResponse
    {
        $subject = match ($type) {
            'question' => Question::query()->findOrFail($id),
            'answer' => Answer::query()->findOrFail($id),
            default => abort(404),
        };

        if ($subject instanceof Question) {
            abort_unless($subject->status === 'published', 404);
        }

        $data = $request->validate([
            'body' => ['required', 'string', 'min:2', 'max:600'],
        ]);

        $comment = $subject->comments()->create([
            'user_id' => $request->user()->id,
            'body' => trim($data['body']),
        ]);

        $question = $subject instanceof Answer ? $subject->question : $subject;
        $question?->forceFill(['last_activity_at' => now()])->save();

        return redirect()
            ->to($question->url().'#comment-'.$comment->id)
            ->with('status', __('qa.flash.comment_created'));
    }

    public function destroy(Request $request, Comment $comment): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && ((int) $user->id === (int) $comment->user_id || $user->isAdmin()), 403);

        $question = $comment->question();
        $comment->delete();

        return redirect()
            ->to($question->url().'#comments')
            ->with('status', __('qa.flash.comment_deleted'));
    }
}
