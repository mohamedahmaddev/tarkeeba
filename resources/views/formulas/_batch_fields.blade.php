@php
    $batch = $batch ?? null;
    $componentRows = old('components');
    if ($componentRows === null) {
        $componentRows = $batch && $batch->components->isNotEmpty()
            ? $batch->components->map(fn ($c) => [
                'role' => $c->role, 'name' => $c->name, 'amount_value' => $c->amount_value,
                'unit' => $c->unit?->code, 'amount_text' => $c->amount_text, 'note' => $c->note,
            ])->all()
            : [
                ['role' => 'oil', 'name' => '', 'amount_value' => '', 'unit' => 'g', 'amount_text' => '', 'note' => ''],
                ['role' => 'alcohol', 'name' => '', 'amount_value' => '', 'unit' => 'ml', 'amount_text' => '', 'note' => ''],
            ];
    }
    $attributeRows = old('attributes');
    if ($attributeRows === null) {
        $attributeRows = $batch && $batch->attributes->isNotEmpty()
            ? $batch->attributes->map(fn ($a) => ['key' => $a->key, 'value' => $a->value_text ?? $a->value_number, 'unit' => $a->unit, 'group' => $a->group])->all()
            : [['key' => '', 'value' => '', 'unit' => '', 'group' => 'process']];
    }
@endphp

<h2 class="mt-4">{{ __('site.batch.components') }}</h2>
<p class="small muted">{{ __('site.batch.amount_text') }}</p>
<div class="table-wrap">
    <table class="table" id="components-table">
        <thead>
            <tr>
                <th>{{ __('site.batch.role') }}</th>
                <th>{{ __('site.batch.component_name') }}</th>
                <th>{{ __('site.batch.amount') }}</th>
                <th>{{ __('site.batch.unit') }}</th>
                <th>{{ __('site.batch.amount_text') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($componentRows as $index => $row)
                <tr>
                    <td>
                        <select name="components[{{ $index }}][role]">
                            @foreach (\App\Models\BatchComponent::ROLES as $role)
                                <option value="{{ $role }}" @selected(($row['role'] ?? 'other') === $role)>{{ __('site.roles.'.$role) }}</option>
                            @endforeach
                        </select>
                    </td>
                    <td><input type="text" name="components[{{ $index }}][name]" value="{{ $row['name'] ?? '' }}" maxlength="160" dir="auto"></td>
                    <td><input type="number" step="0.001" min="0" name="components[{{ $index }}][amount_value]" value="{{ $row['amount_value'] ?? '' }}"></td>
                    <td>
                        <select name="components[{{ $index }}][unit]">
                            <option value="">—</option>
                            @foreach ($units as $unit)
                                <option value="{{ $unit->code }}" @selected(($row['unit'] ?? '') === $unit->code)>{{ $unit->label() }}</option>
                            @endforeach
                        </select>
                    </td>
                    <td><input type="text" name="components[{{ $index }}][amount_text]" value="{{ $row['amount_text'] ?? '' }}" maxlength="120" dir="auto" placeholder="{{ __('site.batch.amount_text') }}"></td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
<p class="small muted">{{ __('site.common.optional') }}: {{ __('site.batch.add_component') }} — <button class="btn btn-ghost btn-sm" type="button" data-add-component>{{ __('site.common.add') }}</button></p>

<h2 class="mt-4">{{ __('site.batch.conditions') }}</h2>
<div class="form-grid">
    <div class="field">
        <label for="batch_label">{{ __('site.batch.label') }}</label>
        <input id="batch_label" type="text" name="batch_label" maxlength="120" value="{{ old('batch_label', $batch?->label) }}" dir="auto">
    </div>
    <div class="field">
        <label for="mixed_on">{{ __('site.batch.mixed_on') }}</label>
        <input id="mixed_on" type="date" name="mixed_on" value="{{ old('mixed_on', $batch?->mixed_on?->format('Y-m-d')) }}">
    </div>
    <div class="field">
        <label for="alcohol_type">{{ __('site.batch.alcohol_type') }}</label>
        <input id="alcohol_type" type="text" name="alcohol_type" maxlength="120" value="{{ old('alcohol_type', $batch?->alcohol_type) }}" dir="auto">
    </div>
    <div class="field">
        <label for="alcohol_abv">{{ __('site.batch.alcohol_abv') }}</label>
        <input id="alcohol_abv" type="number" step="0.1" min="0" max="100" name="alcohol_abv" value="{{ old('alcohol_abv', $batch?->alcohol_abv) }}">
    </div>
    <div class="field">
        <label for="rest_days">{{ __('site.batch.rest_days') }}</label>
        <input id="rest_days" type="number" min="0" max="3650" name="rest_days" value="{{ old('rest_days', $batch?->rest_days) }}">
    </div>
    <div class="field">
        <label for="storage_place">{{ __('site.batch.storage_place') }}</label>
        <input id="storage_place" type="text" name="storage_place" maxlength="160" value="{{ old('storage_place', $batch?->storage_place) }}" dir="auto">
    </div>
    <div class="field">
        <label for="temperature_c">{{ __('site.batch.temperature') }}</label>
        <input id="temperature_c" type="number" step="0.1" name="temperature_c" value="{{ old('temperature_c', $batch?->temperature_c) }}">
    </div>
    <div class="field">
        <label for="light_exposure">{{ __('site.batch.light') }}</label>
        <input id="light_exposure" type="text" name="light_exposure" maxlength="40" value="{{ old('light_exposure', $batch?->light_exposure) }}" dir="auto">
    </div>
</div>

<h2 class="mt-4">{{ __('site.batch.custom_fields') }}</h2>
<p class="small muted">{{ __('site.batch.custom_key') }} + {{ __('site.batch.custom_value') }}</p>
<div class="table-wrap">
    <table class="table">
        <thead>
            <tr><th>{{ __('site.batch.custom_key') }}</th><th>{{ __('site.batch.custom_value') }}</th><th>{{ __('site.batch.unit') }}</th></tr>
        </thead>
        <tbody>
            @foreach ($attributeRows as $index => $row)
                <tr>
                    <td><input type="text" name="attributes[{{ $index }}][key]" value="{{ $row['key'] ?? '' }}" maxlength="80" dir="auto" placeholder="bath_type"></td>
                    <td><input type="text" name="attributes[{{ $index }}][value]" value="{{ $row['value'] ?? '' }}" maxlength="500" dir="auto"></td>
                    <td><input type="text" name="attributes[{{ $index }}][unit]" value="{{ $row['unit'] ?? '' }}" maxlength="40" dir="auto"></td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
