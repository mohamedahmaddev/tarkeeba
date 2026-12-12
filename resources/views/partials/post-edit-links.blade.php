@inject('postEdits', \App\Services\PostEdits::class)
@inject('settings', \App\Services\Settings::class)
<div class="row small mt-2" style="gap:.5rem">
    @if ($settings->on('post_edit_history'))
        <a href="{{ route('post-edits.history', [$type, $post->id]) }}">{{ __('site.post_edits.history') }}</a>
    @endif
    @auth
        @if ($postEdits->canSuggest(auth()->user(), $post))
            <a href="{{ route('post-edits.create', [$type, $post->id]) }}">{{ __('site.post_edits.suggest') }}</a>
        @endif
    @endauth
</div>
