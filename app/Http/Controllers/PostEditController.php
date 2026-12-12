<?php

namespace App\Http\Controllers;

use App\Models\PostEdit;
use App\Models\Question;
use App\Services\PostEdits;
use App\Services\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class PostEditController extends Controller
{
    public function history(string $type, string $id, PostEdits $edits, Settings $settings): View
    {
        abort_unless($settings->on('post_edit_history'), 404);
        $post = $edits->post($type, $id);
        abort_unless($edits->isPublic($post), 404);
        $history = $edits->forPost($post)->where('status', 'applied')->with('editor')->orderByDesc('applied_at')->orderByDesc('id')->paginate(15);

        return view('post-edits.history', compact('post', 'history'));
    }

    public function create(Request $request, string $type, string $id, PostEdits $edits): View
    {
        $post = $edits->post($type, $id);
        abort_unless($edits->canSuggest($request->user(), $post), 403);
        $version = $edits->version($post);

        return view('post-edits.create', compact('post', 'version', 'type'));
    }

    public function store(Request $request, string $type, string $id, PostEdits $edits): RedirectResponse
    {
        $post = $edits->post($type, $id);
        abort_unless($edits->canSuggest($request->user(), $post), 403);
        $rules = ['body' => ['required', 'string', 'min:20', 'max:20000'], 'summary' => ['required', 'string', 'max:160'], 'version' => ['required', 'string', 'size:64']];
        if ($post instanceof Question) {
            $rules['title'] = ['required', 'string', 'min:10', 'max:180'];
        }
        $data = $request->validate($rules);
        $after = $post instanceof Question ? ['title' => $data['title'], 'body' => $data['body']] : ['body' => $data['body']];
        $edits->suggest($request->user(), $post, $after, $data['summary'], $data['version']);

        return redirect($post->url())->with('status', __('site.post_edits.sent'));
    }

    public function queue(): View
    {
        $pending = PostEdit::query()->where('status', 'pending')->with(['question', 'answer.question', 'editor'])->oldest()->paginate(15);

        return view('post-edits.queue', compact('pending'));
    }

    public function review(Request $request, PostEdit $postEdit, PostEdits $edits): RedirectResponse
    {
        $decision = $request->validate(['decision' => ['required', 'in:applied,rejected']])['decision'];
        $edits->decide($postEdit, $request->user(), $decision);

        return redirect()->route('admin.post-edits.index')->with('status', __('site.admin.saved'));
    }
}
