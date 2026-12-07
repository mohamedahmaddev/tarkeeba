<?php

namespace App\Http\Controllers;

use App\Models\Tag;
use Illuminate\View\View;

class TagController extends Controller
{
    public function index(): View
    {
        return view('tags.index', [
            'tags' => Tag::query()
                ->withCount('questions')
                ->orderByDesc('questions_count')
                ->orderBy('name')
                ->get()
                ->filter(fn (Tag $tag) => $tag->questions_count > 0)
                ->values(),
            'seo' => ['title' => __('qa.tags.title'), 'description' => __('qa.tags.lead')],
        ]);
    }

    public function show(Tag $tag): View
    {
        $questions = $tag->questions()->published()->with(['user.badges', 'tags'])->orderByDesc('created_at')->paginate(15);

        // A tag with nothing published under it is not a page.
        abort_if($questions->total() === 0, 404);

        return view('tags.show', [
            'tag' => $tag,
            'questions' => $questions,
            'seo' => ['title' => __('qa.tags.show_title', ['tag' => $tag->name()]), 'description' => __('qa.tags.show_lead', ['tag' => $tag->name()])],
        ]);
    }
}
