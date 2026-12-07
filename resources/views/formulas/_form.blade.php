@php
    $current = $formula ?? null;
    $rows = old('ingredients');
    if ($rows === null) {
        $rows = $current && $current->ingredients->isNotEmpty()
            ? $current->ingredients->map(fn ($i) => ['oil_id' => $i->oil_id, 'name' => $i->name, 'percent' => $i->percent, 'note' => $i->note])->all()
            : [['oil_id' => $selectedOil ?? null, 'name' => '', 'percent' => '', 'note' => '']];
    }
@endphp

<div class="form-grid">
    <div class="field field-full">
        <label for="title">{{ __('site.formula.title') }}</label>
        <input id="title" type="text" name="title" value="{{ old('title', $current?->title) }}" required maxlength="120" dir="auto">
    </div>

    <div class="field">
        <label for="section_id">{{ __('site.formula.section') }}</label>
        <select id="section_id" name="section_id">
            <option value="">{{ __('site.filters.all') }}</option>
            @foreach ($sections as $item)
                <option value="{{ $item->id }}" @selected((int) old('section_id', $current?->section_id) === $item->id)>
                    {{ $item->parent ? $item->parent->name().' — ' : '' }}{{ $item->name() }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="field">
        <label for="oil_id">{{ __('site.formula.oil') }}</label>
        <select id="oil_id" name="oil_id">
            <option value="">{{ __('site.filters.all') }}</option>
            @foreach ($oils as $oil)
                <option value="{{ $oil->id }}" @selected((int) old('oil_id', $current?->oil_id) === $oil->id)>{{ $oil->displayName() }}</option>
            @endforeach
        </select>
    </div>

    <div class="field">
        <label for="oil_percent">{{ __('site.formula.oil_percent') }}</label>
        <input id="oil_percent" type="number" step="0.01" min="0" max="100" name="oil_percent" value="{{ old('oil_percent', $current?->oil_percent) }}">
    </div>

    <div class="field">
        <label for="alcohol_type">{{ __('site.formula.alcohol_type') }}</label>
        <select id="alcohol_type" name="alcohol_type">
            <option value="">—</option>
            @foreach (__('site.alcohol_types') as $key => $label)
                <option value="{{ $key }}" @selected(old('alcohol_type', $current?->alcohol_type) === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </div>

    <div class="field">
        <label for="alcohol_percent">{{ __('site.formula.alcohol_percent') }}</label>
        <input id="alcohol_percent" type="number" step="0.01" min="0" max="100" name="alcohol_percent" value="{{ old('alcohol_percent', $current?->alcohol_percent) }}">
    </div>

    <div class="field">
        <label for="water_percent">{{ __('site.formula.water_percent') }}</label>
        <input id="water_percent" type="number" step="0.01" min="0" max="100" name="water_percent" value="{{ old('water_percent', $current?->water_percent) }}">
    </div>

    <div class="field">
        <label for="maceration_days">{{ __('site.formula.maceration') }}</label>
        <input id="maceration_days" type="number" min="0" max="3650" name="maceration_days" value="{{ old('maceration_days', $current?->maceration_days) }}">
    </div>

    <div class="field field-full">
        <label for="additives">{{ __('site.formula.additives') }}</label>
        <input id="additives" type="text" name="additives" maxlength="500" value="{{ old('additives', $current?->additives) }}" dir="auto">
    </div>

    <div class="field field-full">
        <label for="notes">{{ __('site.formula.notes') }}</label>
        <textarea id="notes" name="notes" maxlength="5000" dir="auto">{{ old('notes', $current?->notes) }}</textarea>
    </div>
</div>

<h3 class="mt-3">{{ __('site.formula.ingredients') }}</h3>
<div class="stack-sm" id="ingredients">
    @foreach ($rows as $index => $row)
        <div class="card card-tight">
            <div class="form-grid">
                <div class="field">
                    <label>{{ __('site.formula.ingredient_oil') }}</label>
                    <select name="ingredients[{{ $index }}][oil_id]">
                        <option value="">{{ __('site.filters.all') }}</option>
                        @foreach ($oils as $oil)
                            <option value="{{ $oil->id }}" @selected((int) ($row['oil_id'] ?? 0) === $oil->id)>{{ $oil->displayName() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label>{{ __('site.formula.ingredient_name') }}</label>
                    <input type="text" name="ingredients[{{ $index }}][name]" value="{{ $row['name'] ?? '' }}" maxlength="80" dir="auto">
                </div>
                <div class="field">
                    <label>{{ __('site.formula.ingredient_percent') }}</label>
                    <input type="number" step="0.01" min="0" max="100" name="ingredients[{{ $index }}][percent]" value="{{ $row['percent'] ?? '' }}">
                </div>
                <div class="field">
                    <label>{{ __('site.formula.ingredient_note') }}</label>
                    <input type="text" name="ingredients[{{ $index }}][note]" value="{{ $row['note'] ?? '' }}" maxlength="120" dir="auto">
                </div>
            </div>
        </div>
    @endforeach
</div>

<input type="text" name="nickname" class="hp-field" tabindex="-1" autocomplete="off" aria-hidden="true">
<input type="hidden" name="form_time" value="{{ time() }}">

<div class="row mt-3">
    <button class="btn btn-gold" type="submit">{{ __('site.actions.save') }}</button>
    <a class="btn btn-plain" href="{{ $current ? $current->url() : route('formulas.index') }}">{{ __('site.actions.cancel') }}</a>
</div>
