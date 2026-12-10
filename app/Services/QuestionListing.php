<?php

namespace App\Services;

use App\Models\Question;
use App\Models\Tag;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * The questions index page: which questions, in what order, and the counts and
 * tags around them. The controller asks for the page data and hands it to the
 * view.
 */
class QuestionListing
{
    /** @return array<string, mixed> */
    public function page(Request $request): array
    {
        $sort = $request->string('sort')->toString() ?: 'newest';
        $tagSlug = $request->string('tag')->toString();
        $term = trim($request->string('q')->toString());

        $query = Question::query()->published()->with(['user.badges', 'tags']);

        if ($tagSlug !== '') {
            $query->whereHas('tags', fn ($tag) => $tag->where('slug', $tagSlug));
        }

        if ($term !== '') {
            $like = '%'.mb_strtolower($term).'%';
            $query->where(function ($inner) use ($like) {
                $inner->whereRaw('lower(title) like ?', [$like])
                    ->orWhereRaw('lower(body) like ?', [$like]);
            });
        }

        match ($sort) {
            'votes' => $query->orderByDesc('votes_count')->orderByDesc('created_at'),
            'active' => $query->orderByDesc('last_activity_at'),
            'unanswered' => $query->where('answers_count', 0)->orderByDesc('created_at'),
            default => $query->orderByDesc('created_at'),
        };

        return [
            'questions' => $query->paginate(30)->withQueryString(),
            'sort' => $sort,
            'term' => $term,
            'activeTag' => $tagSlug !== '' ? Tag::query()->where('slug', $tagSlug)->first() : null,
            'tags' => Tag::query()->orderByDesc('questions_count')->limit(24)->get(),
            'stats' => [
                'questions' => Question::query()->published()->count(),
                'answers' => DB::table('answers')->count(),
                'answered' => Question::query()->published()->where('answers_count', '>', 0)->count(),
            ],
            'seo' => [
                'title' => __('qa.index.title'),
                'description' => __('qa.index.lead'),
            ],
        ];
    }
}
