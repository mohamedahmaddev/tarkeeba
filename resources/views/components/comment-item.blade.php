@props(['comment', 'commentable', 'replies' => null])
@php
    $morph = $commentable->getMorphClass();
@endphp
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

    @auth
        <details class="comment-reply-toggle">
            <summary>{{ __('qa.comments.reply') }}</summary>
            <form class="comment-form" method="post" action="{{ route('comments.store', [$morph, $commentable->id]) }}">
                @csrf
                <input type="hidden" name="parent_id" value="{{ $comment->id }}">
                <x-solvent-warning />
                <textarea name="body" rows="2" required minlength="2" maxlength="600" placeholder="{{ __('qa.comments.reply_placeholder') }}"></textarea>
                <button class="btn btn-plain btn-sm" type="submit">{{ __('qa.comments.post') }}</button>
            </form>
        </details>
    @endauth

    @if ($replies && $replies->isNotEmpty())
        <ul class="comment-list comment-replies">
            @foreach ($replies as $reply)
                <x-comment-item :comment="$reply" :commentable="$commentable" />
            @endforeach
        </ul>
    @endif
</li>
