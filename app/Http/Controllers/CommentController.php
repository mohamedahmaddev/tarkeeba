<?php

namespace App\Http\Controllers;

use App\Models\AlcoholBrand;
use App\Models\AlcoholType;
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
            'alcohol-brand' => AlcoholBrand::query()->findOrFail($id),
            'alcohol-type' => AlcoholType::query()->findOrFail($id),
            default => abort(404),
        };

        if ($subject instanceof Question) {
            abort_unless($subject->status === 'published', 404);
        }

        $data = $request->validate([
            'body' => ['required', 'string', 'min:2', 'max:600'],
            'parent_id' => ['nullable', 'integer'],
        ]);

        $comment = $subject->comments()->create([
            'user_id' => $request->user()->id,
            'body' => trim($data['body']),
            'parent_id' => $this->threadRoot($subject, $data['parent_id'] ?? null),
        ]);

        $target = $subject instanceof Answer ? $subject->question : $subject;

        if ($target instanceof Question) {
            $target->forceFill(['last_activity_at' => now()])->save();
        }

        return redirect()
            ->to($target->url().'#comment-'.$comment->id)
            ->with('status', __('qa.flash.comment_created'));
    }

    /**
     * One level of replies, then the same thread: a reply to a reply hangs off
     * the top comment it belongs to, so a long conversation stays readable on a
     * phone instead of walking off the side of the screen.
     */
    private function threadRoot(\Illuminate\Database\Eloquent\Model $subject, mixed $parentId): ?int
    {
        if (blank($parentId)) {
            return null;
        }

        $parent = Comment::query()->find((int) $parentId);

        if (! $parent) {
            return null;
        }

        $sameThread = $parent->commentable_type === $subject->getMorphClass()
            && (int) $parent->commentable_id === (int) $subject->getKey();

        if (! $sameThread) {
            return null;
        }

        return $parent->parent_id ? (int) $parent->parent_id : (int) $parent->id;
    }

    public function destroy(Request $request, Comment $comment): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && ((int) $user->id === (int) $comment->user_id || $user->isAdmin()), 403);

        $url = $comment->subjectUrl();
        $comment->delete();

        return redirect()
            ->to($url)
            ->with('status', __('qa.flash.comment_deleted'));
    }
}
