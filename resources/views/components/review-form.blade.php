@props(['targetType', 'targetId', 'review' => null])
@auth
    <form method="post" action="{{ route('reviews.store', [$targetType, $targetId]) }}" class="card mt-2">
        @csrf
        <h3>{{ $review ? __('site.actions.update_review') : __('site.actions.write_review') }}</h3>
        <div class="form-grid">
            <div class="field">
                <label for="rating-{{ $targetType }}-{{ $targetId }}">{{ __('site.review.rating') }}</label>
                <select id="rating-{{ $targetType }}-{{ $targetId }}" name="rating" required>
                    @for ($i = 5; $i >= 1; $i--)
                        <option value="{{ $i }}" @selected((int) old('rating', $review?->rating) === $i)>{{ str_repeat('★', $i) }} ({{ $i }})</option>
                    @endfor
                </select>
            </div>
            <div class="field">
                <label for="title-{{ $targetType }}-{{ $targetId }}">{{ __('site.review.title') }}</label>
                <input id="title-{{ $targetType }}-{{ $targetId }}" type="text" name="title" maxlength="100" value="{{ old('title', $review?->title) }}">
            </div>
            <div class="field field-full">
                <label for="body-{{ $targetType }}-{{ $targetId }}">{{ __('site.review.body') }}</label>
                <x-solvent-warning />
                <textarea id="body-{{ $targetType }}-{{ $targetId }}" name="body" maxlength="2000" dir="auto">{{ old('body', $review?->body) }}</textarea>
            </div>
            <input type="text" name="nickname" class="hp-field" tabindex="-1" autocomplete="off" aria-hidden="true">
            <input type="hidden" name="form_time" value="{{ time() }}">
        </div>
        <button class="btn btn-gold mt-2" type="submit">{{ __('site.actions.save') }}</button>
    </form>
@else
    <p class="card mt-2 small muted" style="margin-block:1rem 0">
        {{ __('site.review.login_to_review') }}
        <a href="{{ route('login') }}">{{ __('site.nav.login') }}</a>
    </p>
@endauth
