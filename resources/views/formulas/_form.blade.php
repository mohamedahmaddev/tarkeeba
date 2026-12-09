@csrf
<input type="text" name="nickname" class="hp-field" tabindex="-1" autocomplete="off" aria-hidden="true">
<input type="hidden" name="form_time" value="{{ time() }}">

<h2>{{ __('site.formula.what') }}</h2>
<div class="form-grid">
    <div class="field field-full">
        <label for="title">{{ __('site.formula.title') }}</label>
        <input id="title" type="text" name="title" required maxlength="120" value="{{ old('title', $current?->title) }}" dir="auto" data-lookup-oils>
        <div class="hint" id="oil-lookup"></div>
    </div>
    <div class="field">
        <label for="section_id">{{ __('site.formula.section') }}</label>
        <select id="section_id" name="section_id">
            <option value="">—</option>
            @foreach ($sections as $section)
                <option value="{{ $section->id }}" @selected((int) old('section_id', $current?->section_id) === $section->id)>{{ $section->parent ? $section->parent->name().' · ' : '' }}{{ $section->name() }}</option>
            @endforeach
        </select>
    </div>
    <div class="field">
        <label for="oil_id">{{ __('site.formula.oil') }}</label>
        <select id="oil_id" name="oil_id">
            <option value="">—</option>
            @foreach ($oils as $oil)
                <option value="{{ $oil->id }}" @selected((int) old('oil_id', $current?->oil_id ?? $selectedOil) === $oil->id)>{{ $oil->displayName() }}</option>
            @endforeach
        </select>
    </div>
    <div class="field">
        <label for="accord">{{ __('site.formula.accord') }}</label>
        <input id="accord" type="text" name="accord" maxlength="120" value="{{ old('accord', $current?->accord) }}" dir="auto">
    </div>
    <div class="field">
        <label for="language">{{ __('site.formula.language') }}</label>
        <select id="language" name="language">
            <option value="ar" @selected(old('language', $current?->language ?? 'ar') === 'ar')>{{ __('site.common.arabic') }}</option>
            <option value="en" @selected(old('language', $current?->language) === 'en')>{{ __('site.common.english') }}</option>
        </select>
    </div>
    <div class="field field-full">
        <label for="summary">{{ __('site.formula.summary') }}</label>
        <input id="summary" type="text" name="summary" maxlength="400" value="{{ old('summary', $current?->summary) }}" dir="auto">
    </div>
    <div class="field field-full">
        <label for="description">{{ __('site.formula.notes') }}</label>
        <x-solvent-warning />
        <textarea id="description" name="description" maxlength="8000" dir="auto">{{ old('description', $current?->description) }}</textarea>
    </div>
</div>

@include('formulas._batch_fields', ['batch' => $batch ?? null, 'units' => $units])

@unless ($current)
    <h2 class="mt-4">{{ __('site.observation.one') }} ({{ __('site.common.optional') }})</h2>
    <div class="form-grid">
        <div class="field">
            <label for="observed_at">{{ __('site.observation.observed_at') }}</label>
            <input id="observed_at" type="date" name="observation[observed_at]" value="{{ old('observation.observed_at') }}">
        </div>
        <div class="field">
            <label for="longevity_hours">{{ __('site.observation.longevity') }}</label>
            <input id="longevity_hours" type="number" step="0.5" min="0" max="72" name="observation[longevity_hours]" value="{{ old('observation.longevity_hours') }}">
        </div>
        <div class="field field-full">
            <label for="verdict">{{ __('site.observation.verdict') }}</label>
            <textarea id="verdict" name="observation[verdict]" maxlength="2000" dir="auto">{{ old('observation.verdict') }}</textarea>
        </div>
        <div class="field">
            <label for="experiment_title">{{ __('site.experiment.title') }} ({{ __('site.common.optional') }})</label>
            <input id="experiment_title" type="text" name="experiment_title" maxlength="120" value="{{ old('experiment_title') }}" dir="auto">
        </div>
        <div class="field">
            <label for="experiment_variable">{{ __('site.experiment.variable') }}</label>
            <input id="experiment_variable" type="text" name="experiment_variable" maxlength="120" value="{{ old('experiment_variable') }}" dir="auto">
        </div>
    </div>
@endunless

<div class="form-actions">
    <a class="btn btn-plain" href="{{ url()->previous() }}">{{ __('site.actions.cancel') }}</a>
    <button class="btn btn-gold" type="submit">{{ __('site.common.save') }}</button>
</div>
