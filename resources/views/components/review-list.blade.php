@props(['reviews', 'empty' => null])
<div class="card mt-2">
    <h3>{{ __('site.review.plural') }}</h3>
    @forelse ($reviews as $review)
        <div class="review">
            <div class="review-head">
                <a class="row small" href="{{ $review->user->url() }}" style="gap:.45rem">
                    <x-avatar :user="$review->user" />
                    <span>{{ $review->user->name }}</span>
                </a>
                <x-stars :value="$review->rating" />
                <span class="tiny muted">{{ $review->created_at?->diffForHumans() }}</span>
                @can('delete', $review)
                    <form action="{{ route('reviews.destroy', $review) }}" method="post" style="margin-inline-start:auto">
                        @csrf @method('DELETE')
                        <button class="btn btn-danger btn-sm" type="submit">{{ __('site.actions.delete') }}</button>
                    </form>
                @endcan
            </div>
            @if ($review->title)
                <div style="margin-block-start:.4rem; font-weight:600">{{ $review->title }}</div>
            @endif
            @if ($review->body)
                <div class="review-body prose" dir="auto">{{ $review->body }}</div>
            @endif
        </div>
    @empty
        <p class="small muted" style="margin:0">{{ $empty ?? __('site.review.empty') }}</p>
    @endforelse
</div>
