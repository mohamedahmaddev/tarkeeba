@props(['commentable', 'comments', 'title' => null])
@php
    $morph = $commentable->getMorphClass();
    $anchor = 'comments-'.$morph.'-'.$commentable->id;
    $all = collect($comments);
    $top = $all->whereNull('parent_id');
    $byParent = $all->whereNotNull('parent_id')->groupBy('parent_id');
    $total = $all->count();
@endphp
<section class="comments" id="{{ $anchor }}">
    <h4 class="comments-head">
        {{ $title ?? __('qa.comments.title') }}
        <span class="muted">({{ $total }})</span>
    </h4>

    @if ($top->isEmpty())
        <p class="tiny muted">{{ __('qa.comments.empty') }}</p>
    @else
        <ul class="comment-list">
            @foreach ($top as $comment)
                <x-comment-item
                    :comment="$comment"
                    :commentable="$commentable"
                    :replies="$byParent->get($comment->id, collect())" />
            @endforeach
        </ul>
    @endif

    @auth
        <form class="comment-form" method="post" action="{{ route('comments.store', [$morph, $commentable->id]) }}">
            @csrf
            <x-solvent-warning />
            <textarea name="body" rows="2" required minlength="2" maxlength="600" placeholder="{{ __('qa.comments.placeholder') }}"></textarea>
            @error('body') <div class="error">{{ $message }}</div> @enderror
            <button class="btn btn-plain btn-sm" type="submit">{{ __('qa.comments.post') }}</button>
        </form>
    @else
        <p class="tiny muted">{{ __('qa.comments.login') }} <a href="{{ route('login') }}">{{ __('site.nav.login') }}</a></p>
    @endauth
</section>
