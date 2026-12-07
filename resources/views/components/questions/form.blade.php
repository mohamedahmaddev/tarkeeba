@props(['question' => null, 'formulaSlug' => null])
@php
    $editing = $question !== null;
    $action = $editing ? route('questions.update', $question->slug) : route('questions.store');
    $tagValue = old('tags_input', $editing ? $question->tags->map(fn ($tag) => $tag->name)->implode('، ') : '');
@endphp
<form method="post" action="{{ $action }}" class="card">
    @csrf
    @if ($editing) @method('put') @endif

    <div class="field">
        <label for="title">{{ __('qa.form.title_label') }}</label>
        <input id="title" name="title" required minlength="10" maxlength="180" value="{{ old('title', $question->title ?? '') }}">
        <div class="tiny muted">{{ __('qa.form.title_hint') }}</div>
        @error('title') <div class="error">{{ $message }}</div> @enderror
    </div>

    <div class="field">
        <label for="body">{{ __('qa.form.body_label') }}</label>
        <textarea id="body" name="body" rows="10" required minlength="20">{{ old('body', $question->body ?? '') }}</textarea>
        <div class="tiny muted">{{ __('qa.form.body_hint') }}</div>
        @error('body') <div class="error">{{ $message }}</div> @enderror
    </div>

    <div class="field">
        <label for="tags_input">{{ __('qa.form.tags_label') }}</label>
        <input id="tags_input" name="tags_input" value="{{ $tagValue }}">
        <div class="tiny muted">{{ __('qa.form.tags_hint') }}</div>
        @error('tags') <div class="error">{{ $message }}</div> @enderror
    </div>

    <input type="hidden" name="tags" id="tags-hidden" value="">

    @if ($formulaSlug)
        <input type="hidden" name="formula_slug" value="{{ $formulaSlug }}">
    @endif

    <button class="btn btn-gold" type="submit">{{ $editing ? __('qa.form.update') : __('qa.form.submit') }}</button>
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
