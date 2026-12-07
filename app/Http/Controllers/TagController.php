<?php

namespace App\Http\Controllers;

use App\Models\Tag;
use Illuminate\View\View;

class TagController extends Controller
{
    public function index(): View
    {
        return view('tags.index', [
            // The stored count is refreshed on every boot, so it is the one to
            // trust here. Recounting per row collided with the column name on
            // Postgres, which is why this page broke on the live database.
            'tags' => Tag::query()
                ->where('questions_count', '>', 0)
                ->orderByDesc('questions_count')
                ->orderBy('name')
                ->get(),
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
