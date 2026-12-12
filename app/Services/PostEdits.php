<?php

namespace App\Services;

use App\Models\Answer;
use App\Models\PostEdit;
use App\Models\Question;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

final class PostEdits
{
    public function __construct(private readonly Settings $settings) {}

    public function post(string $type, string $id): Question|Answer
    {
        return match ($type) {
            'question' => Question::query()->findOrFail($id),
            'answer' => Answer::query()->with('question')->findOrFail($id),
            default => abort(404),
        };
    }

    public function isPublic(Question|Answer $post): bool
    {
        return ($post instanceof Question ? $post->status : $post->question?->status) === 'published';
    }

    public function canSuggest(User $user, Question|Answer $post): bool
    {
        return ! $user->isBanned() && ! $user->is_seeded && ! $user->is_community_account && ! $user->is_team
            && $this->isPublic($post) && ! $post->is_seeded && ! $post->is_safety && ! $post->source_url
            && $post->wording !== 'quoted' && $this->settings->on('post_edit_suggestions');
    }

    public function forPost(Question|Answer $post): Builder
    {
        return PostEdit::query()->where($post instanceof Question ? 'question_id' : 'answer_id', $post->id);
    }

    public function snapshot(Question|Answer $post): array
    {
        return $post instanceof Question ? ['title' => $post->title, 'body' => $post->body] : ['body' => $post->body];
    }

    public function suggest(User $user, Question|Answer $post, array $after, string $summary, string $version): void
    {
        DB::transaction(function () use ($user, $post, $after, $summary, $version): void {
            $fresh = $post->newQuery()->lockForUpdate()->findOrFail($post->id);
            abort_unless($this->canSuggest($user, $fresh), 403);
            abort_unless(hash_equals($this->version($fresh), $version), 409, __('site.post_edits.stale'));
            abort_unless(app(\App\Support\PhonePriceGuard::class)->allows(implode("\n", $after)), 422, __('site.post_edits.private_text'));
            $before = $this->snapshot($fresh);
            abort_if($before === $after, 422, __('site.post_edits.unchanged'));
            abort_if($this->forPost($fresh)->where('editor_id', $user->id)->where('status', 'pending')->exists(), 409, __('site.post_edits.pending_exists'));
            $this->record($fresh, $user, $before, $after, $summary, 'pending');
        }, 3);
    }

    public function version(Question|Answer $post): string
    {
        return hash('sha256', json_encode($this->snapshot($post), JSON_THROW_ON_ERROR));
    }

    public function record(Question|Answer $post, User $editor, array $before, array $after, string $summary, string $status): void
    {
        if ($before === $after) {
            return;
        }
        PostEdit::create([
            $post instanceof Question ? 'question_id' : 'answer_id' => $post->id,
            'editor_id' => $editor->id, 'before' => $before, 'after' => $after, 'summary' => $summary,
            'status' => $status, 'applied_at' => $status === 'applied' ? now() : null,
        ]);
    }

    public function decide(PostEdit $edit, User $reviewer, string $decision): void
    {
        abort_unless($reviewer->isAdmin() && ! $reviewer->isBanned(), 403);
        DB::transaction(function () use ($edit, $reviewer, $decision): void {
            // Same lock order as suggest(): target first, then review row.
            $original = $edit->post();
            abort_if($original === null, 404);
            $post = $original->newQuery()->lockForUpdate()->findOrFail($original->id);
            $pending = PostEdit::query()->lockForUpdate()->findOrFail($edit->id);
            abort_unless($pending->status === 'pending', 409);
            if ($decision === 'applied') {
                abort_unless($this->canSuggest($reviewer, $post), 403);
                abort_unless($this->snapshot($post) === $pending->before, 409, __('site.post_edits.stale'));
                $post->update($pending->after);
            }
            $pending->update(['status' => $decision, 'reviewer_id' => $reviewer->id, 'applied_at' => $decision === 'applied' ? now() : null]);
        }, 3);
    }
}
