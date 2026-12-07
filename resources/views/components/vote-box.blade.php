@props(['votable', 'type', 'myVote' => 0])
@php($user = auth()->user())
<div class="vote-box" data-vote-box>
    @if ($user && (int) $user->id !== (int) $votable->user_id && ! $user->is_seeded)
        <form method="post" action="{{ route('votes.store', ['type' => $type, 'id' => $votable->id]) }}" data-vote-form>
            @csrf
            <button type="submit" name="value" value="1" class="vote-btn {{ $myVote === 1 ? 'is-on' : '' }}"
                    title="{{ __('qa.vote.up') }}" aria-label="{{ __('qa.vote.up') }}">
                <x-icon name="arrow-up" :size="18" />
            </button>
            <span class="vote-count" data-vote-count>{{ $votable->votes_count }}</span>
            <button type="submit" name="value" value="-1" class="vote-btn {{ $myVote === -1 ? 'is-on' : '' }}"
                    title="{{ __('qa.vote.down') }}" aria-label="{{ __('qa.vote.down') }}">
                <x-icon name="arrow-down" :size="18" />
            </button>
        </form>
    @else
        <div class="vote-static" title="{{ $user ? __('qa.vote.self') : __('qa.vote.login') }}">
            <span class="vote-btn is-disabled"><x-icon name="arrow-up" :size="18" /></span>
            <span class="vote-count">{{ $votable->votes_count }}</span>
            <span class="vote-btn is-disabled"><x-icon name="arrow-down" :size="18" /></span>
        </div>
    @endif
</div>
