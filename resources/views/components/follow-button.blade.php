@props(['user'])
@auth
    @unless (auth()->id() === $user->id)
        @php
            $following = \App\Models\Follow::query()
                ->where('follower_id', auth()->id())
                ->where('followed_id', $user->id)
                ->exists();
        @endphp
        <form method="post" action="{{ route('follows.toggle', $user) }}" class="inline">
            @csrf
            <button class="btn btn-sm {{ $following ? 'btn-plain' : 'btn-gold' }}" type="submit" aria-pressed="{{ $following ? 'true' : 'false' }}">
                <x-icon :name="$following ? 'check' : 'plus'" :size="15" />
                {{ $following ? __('site.follow.following') : __('site.follow.follow') }}
            </button>
        </form>
    @endunless
@endauth
