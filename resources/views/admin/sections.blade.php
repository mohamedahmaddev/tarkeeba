@extends('layouts.admin')

@section('title', __('site.admin.sections'))

@section('admin')
<div class="card">
    <h2>{{ __('site.admin.new_section') }}</h2>
    <form method="post" action="{{ route('admin.sections.store') }}" class="form-grid mt-2">
        @csrf
        <div class="field">
            <label for="name_ar">{{ __('site.admin.name_ar') }}</label>
            <input id="name_ar" type="text" name="name_ar" required maxlength="80" dir="auto">
        </div>
        <div class="field">
            <label for="name_en">{{ __('site.admin.name_en') }}</label>
            <input id="name_en" type="text" name="name_en" required maxlength="80">
        </div>
        <div class="field">
            <label for="parent_id">{{ __('site.admin.parent') }}</label>
            <select id="parent_id" name="parent_id">
                <option value="">—</option>
                @foreach ($all as $item)
                    <option value="{{ $item->id }}">{{ $item->name() }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="icon">{{ __('site.admin.icon') }}</label>
            <input id="icon" type="text" name="icon" maxlength="8" placeholder="🕌">
        </div>
        <div class="field">
            <label for="position">{{ __('site.admin.position') }}</label>
            <input id="position" type="number" name="position" min="0" max="999" value="0">
        </div>
        <div class="field">
            <label for="description_ar">{{ __('site.admin.name_ar') }} — {{ __('site.house.description') }}</label>
            <input id="description_ar" type="text" name="description_ar" maxlength="500" dir="auto">
        </div>
        <div class="field">
            <label for="description_en">{{ __('site.admin.name_en') }} — {{ __('site.house.description') }}</label>
            <input id="description_en" type="text" name="description_en" maxlength="500">
        </div>
        <div class="field-full">
            <button class="btn btn-gold" type="submit">{{ __('site.actions.add') }}</button>
        </div>
    </form>
</div>

@foreach ($sections as $root)
    <div class="card mt-2">
        <div class="row-between">
            <strong>{{ $root->icon }} {{ $root->name() }}</strong>
            <span class="tiny muted">{{ $root->slug }}</span>
        </div>

        <form method="post" action="{{ route('admin.sections.update', $root) }}" class="form-grid mt-2">
            @csrf @method('PUT')
            <div class="field">
                <label>{{ __('site.admin.name_ar') }}</label>
                <input type="text" name="name_ar" value="{{ $root->name_ar }}" required maxlength="80" dir="auto">
            </div>
            <div class="field">
                <label>{{ __('site.admin.name_en') }}</label>
                <input type="text" name="name_en" value="{{ $root->name_en }}" required maxlength="80">
            </div>
            <div class="field">
                <label>{{ __('site.admin.icon') }}</label>
                <input type="text" name="icon" value="{{ $root->icon }}" maxlength="8">
            </div>
            <div class="field">
                <label>{{ __('site.admin.position') }}</label>
                <input type="number" name="position" value="{{ $root->position }}" min="0" max="999">
            </div>
            <div class="field">
                <label>{{ __('site.admin.active') }}</label>
                <select name="is_active">
                    <option value="1" @selected($root->is_active)>{{ __('site.admin.yes') }}</option>
                    <option value="0" @selected(! $root->is_active)>{{ __('site.admin.no') }}</option>
                </select>
            </div>
            <div class="field-full row">
                <button class="btn btn-ghost btn-sm" type="submit">{{ __('site.actions.save') }}</button>
            </div>
        </form>

        @if ($root->children->isNotEmpty())
            <hr class="divider">
            <div class="grid grid-3">
                @foreach ($root->children as $child)
                    <div class="card card-tight">
                        <div class="row-between">
                            <span>{{ $child->icon }} {{ $child->name() }}</span>
                            <form method="post" action="{{ route('admin.sections.destroy', $child) }}" onsubmit="return confirm('{{ __('site.actions.confirm') }}')">
                                @csrf @method('DELETE')
                                <button class="btn btn-danger btn-sm" type="submit" aria-label="{{ __('site.actions.delete') }}"><x-icon name="trash" :size="14" /></button>
                            </form>
                        </div>
                        <form method="post" action="{{ route('admin.sections.update', $child) }}" class="stack-sm mt-1">
                            @csrf @method('PUT')
                            <input type="text" name="name_ar" value="{{ $child->name_ar }}" required maxlength="80" dir="auto">
                            <input type="text" name="name_en" value="{{ $child->name_en }}" required maxlength="80">
                            <input type="hidden" name="parent_id" value="{{ $root->id }}">
                            <input type="hidden" name="icon" value="{{ $child->icon }}">
                            <input type="hidden" name="position" value="{{ $child->position }}">
                            <input type="hidden" name="is_active" value="{{ $child->is_active ? 1 : 0 }}">
                            <button class="btn btn-plain btn-sm" type="submit">{{ __('site.actions.save') }}</button>
                        </form>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
@endforeach
@endsection
