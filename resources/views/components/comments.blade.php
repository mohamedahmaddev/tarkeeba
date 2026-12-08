@props(['commentable', 'comments', 'title' => null])
@php
    $morph = $commentable->getMorphClass();
    $anchor = 'comments-'.$morph.'-'.$commentable->id;
@endphp
<section class="comments" id="{{ $anchor }}">
    <h4 class="comments-head">
        {{ $title ?? __('qa.comments.title') }}
        <span class="muted">({{ $comments->count() }})</span>
    </h4>

    @if ($comments->isEmpty())
        <p class="tiny muted">{{ __('qa.comments.empty') }}</p>
    @else
        <ul class="comment-list">
            @foreach ($comments as $comment)
                <li class="comment" id="comment-{{ $comment->id }}">
                    <div class="comment-meta">
                        <x-author-line :user="$comment->user" :date="$comment->created_at" />
                        @auth
                            @if ((int) auth()->id() === (int) $comment->user_id || auth()->user()->isAdmin())
                                <form method="post" action="{{ route('comments.destroy', $comment) }}" onsubmit="return confirm('{{ __('qa.comments.delete_confirm') }}')">
                                    @csrf @method('delete')
                                    <button class="btn btn-plain btn-sm" type="submit" title="{{ __('qa.comments.delete') }}"><x-icon name="trash" :size="12" /></button>
                                </form>
                            @endif
                        @endauth
                    </div>
                    <div class="comment-body" dir="auto">{!! nl2br(e($comment->body)) !!}</div>
                </li>
            @endforeach
        </ul>
    @endif

    @auth
        <form class="comment-form" method="post" action="{{ route('comments.store', [$morph, $commentable->id]) }}">
            @csrf
            <textarea name="body" rows="2" required minlength="2" maxlength="600" placeholder="{{ __('qa.comments.placeholder') }}"></textarea>
            @error('body') <div class="error">{{ $message }}</div> @enderror
            <button class="btn btn-plain btn-sm" type="submit">{{ __('qa.comments.post') }}</button>
        </form>
    @else
        <p class="tiny muted">{{ __('qa.comments.login') }} <a href="{{ route('login') }}">{{ __('site.nav.login') }}</a></p>
    @endauth
</section>
