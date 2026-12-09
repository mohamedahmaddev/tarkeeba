@props(['question' => null, 'formulaSlug' => null, 'codeName' => null, 'alcoholBrandSlug' => null, 'alcoholTypeSlug' => null])
@php
    $editing = $question !== null;
    $action = $editing ? route('questions.update', $question->slug) : route('questions.store');
    $tagValue = old('tags_input', $editing ? $question->tags->map(fn ($tag) => $tag->name)->implode('، ') : '');
@endphp
@php
    $nearDuplicates = session('near_duplicates');
@endphp
<form method="post" action="{{ $action }}" class="card">
    @csrf
    @if ($editing) @method('put') @endif

    @if ($nearDuplicates)
        <div class="notice notice-soft dup-suggest">
            <div>
                <strong>{{ __('qa.duplicate.near_title') }}</strong>
                <ul class="dup-suggest-list">
                    @foreach ($nearDuplicates as $row)
                        <li>
                            <a href="{{ $row['url'] }}">{{ $row['title'] }}</a>
                            <span class="tiny muted">({{ $row['answers_count'] }})</span>
                        </li>
                    @endforeach
                </ul>
                <p class="tiny muted">{{ __('qa.duplicate.near_hint') }}</p>
            </div>
        </div>
    @endif

    <div class="field">
        <label for="title">{{ __('qa.form.title_label') }}</label>
        <input id="title" name="title" required minlength="10" maxlength="180" value="{{ old('title', $question->title ?? ($codeName ? $codeName.' — ' : '')) }}">
        <div class="tiny muted">{{ __('qa.form.title_hint') }}</div>
        @error('title') <div class="error">{{ $message }}</div> @enderror
    </div>

    <div class="field">
        <label for="body">{{ __('qa.form.body_label') }}</label>
        <x-solvent-warning />
        <textarea id="body" name="body" rows="10" required minlength="20">{{ old('body', $question->body ?? '') }}</textarea>
        <div class="tiny muted">{{ __('qa.form.body_hint') }}</div>
        @error('body') <div class="error">{{ $message }}</div> @enderror
    </div>

    <fieldset class="qa-details-form">
        <legend>{{ __('qa.details.heading') }}</legend>
        <p class="tiny muted">{{ __('qa.details.hint') }}</p>
        @foreach (\App\Models\Question::DETAIL_KEYS as $detailKey)
            <div class="field">
                <label for="detail_{{ $detailKey }}">{{ __('qa.details.'.$detailKey) }}</label>
                @if ($detailKey === 'outcome')
                    <textarea id="detail_{{ $detailKey }}" name="detail_{{ $detailKey }}" rows="3" maxlength="1000">{{ old('detail_'.$detailKey, $question?->detail($detailKey)) }}</textarea>
                @elseif ($detailKey === 'aging_days')
                    <input id="detail_{{ $detailKey }}" name="detail_{{ $detailKey }}" type="number" min="0" max="3650" value="{{ old('detail_'.$detailKey, $question?->detail($detailKey)) }}">
                @else
                    <input id="detail_{{ $detailKey }}" name="detail_{{ $detailKey }}" maxlength="120" value="{{ old('detail_'.$detailKey, $question?->detail($detailKey)) }}">
                @endif
                @error('detail_'.$detailKey) <div class="error">{{ $message }}</div> @enderror
            </div>
        @endforeach
    </fieldset>

    <div class="field">
        <label for="tags_input">{{ __('qa.form.tags_label') }}</label>
        <input id="tags_input" name="tags_input" value="{{ $tagValue }}">
        <div class="tiny muted">{{ __('qa.form.tags_hint') }}</div>
        @error('tags') <div class="error">{{ $message }}</div> @enderror
    </div>

    <input type="hidden" name="tags" id="tags-hidden" value="">
    @if ($alcoholBrandSlug)
        <input type="hidden" name="alcohol_brand_slug" value="{{ $alcoholBrandSlug }}">
    @endif
    @if ($alcoholTypeSlug)
        <input type="hidden" name="alcohol_type_slug" value="{{ $alcoholTypeSlug }}">
    @endif

    @if ($formulaSlug)
        <input type="hidden" name="formula_slug" value="{{ $formulaSlug }}">
    @endif

    @if ($nearDuplicates)
        <input type="hidden" name="confirm_unique" value="1">
    @endif

    <button class="btn btn-gold" type="submit">{{ $editing ? __('qa.form.update') : ($nearDuplicates ? __('qa.duplicate.publish_anyway') : __('qa.form.submit')) }}</button>
</form>
<script>
(function () {
    var input = document.getElementById('tags_input');
    var hidden = document.getElementById('tags-hidden');
    var form = input ? input.closest('form') : null;
    if (!input || !hidden || !form) return;
    form.addEventListener('submit', function () {
        hidden.remove();
        input.value.split(/[,،]/).map(function (part) { return part.trim(); }).filter(Boolean).slice(0, 5).forEach(function (name) {
            var field = document.createElement('input');
            field.type = 'hidden';
            field.name = 'tags[]';
            field.value = name;
            form.appendChild(field);
        });
    });
})();
</script>
