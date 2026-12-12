<?php

namespace App\Http\Controllers;

use App\Models\Question;
use App\Models\Tag;
use App\Models\User;
use App\Services\CommunityReview;
use App\Services\PostEdits;
use App\Services\Settings;
use App\Services\TagService;
use App\Support\SearchText;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

final class QuestionRetagController extends Controller
{
    public function __construct(private readonly Settings $settings, private readonly CommunityReview $community) {}

    public function allowed(?User $member, Question $question): bool
    {
        return $member && $this->community->allowed($member) && $this->settings->on('community_retag')
            && $question->status === 'published' && ! $question->is_seeded && ! $question->source_url
            && (int) $member->id !== (int) $question->user_id;
    }

    public function edit(Request $request, Question $question): View
    {
        abort_unless($this->allowed($request->user(), $question), 403);
        $current = $question->tags()->pluck('tags.id')->map(fn ($id) => (int) $id)->sort()->values()->all();
        $available = Tag::query()->orderBy('name')->orderByDesc('questions_count')->orderBy('id')
            ->get(['id', 'name', 'name_en'])->groupBy(fn (Tag $tag) => SearchText::normalize($tag->name()))
            ->map(fn ($group) => $group->first(fn (Tag $tag) => in_array((int) $tag->id, $current, true)) ?? $group->first())
            ->values();
        $version = $this->version($current);

        return view('questions.retag', compact('question', 'current', 'available', 'version'));
    }

    public function update(Request $request, Question $question, PostEdits $edits, TagService $tags): RedirectResponse
    {
        abort_unless($this->allowed($request->user(), $question), 403);
        $data = $request->validate([
            'tags' => ['required', 'array', 'min:1', 'max:5'],
            'tags.*' => ['required', 'integer', 'distinct', 'exists:tags,id'],
            'version' => ['required', 'string', 'size:64'],
        ]);
        DB::transaction(function () use ($request, $question, $data, $edits, $tags): void {
            $thread = Question::query()->lockForUpdate()->findOrFail($question->id);
            abort_unless($this->allowed($request->user(), $thread), 403);
            $before = $thread->tags()->pluck('tags.id')->map(fn ($id) => (int) $id)->sort()->values()->all();
            abort_unless(hash_equals($this->version($before), $data['version']), 409);
            $after = collect($data['tags'])->map(fn ($id) => (int) $id)->sort()->values()->all();
            $uniqueLabels = Tag::query()->whereKey($after)->get()->map(fn (Tag $tag) => SearchText::normalize($tag->name()))->unique();
            abort_unless($uniqueLabels->count() === count($after), 422);
            if ($before !== $after) {
                $thread->tags()->sync($after);
                $tags->refreshCounts();
                $edits->record($thread, $request->user(), ['tags' => $before], ['tags' => $after], '', 'applied');
            }
        }, 3);

        return redirect($question->url())->with('status', __('site.retag.saved'));
    }

    private function version(array $ids): string
    {
        return hash('sha256', implode(',', $ids));
    }
}
