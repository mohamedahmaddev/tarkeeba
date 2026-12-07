@extends('layouts.admin')

@section('title', __('site.admin.attributes'))

@section('content')
<div class="card">
    <h1>{{ __('site.admin.attributes') }}</h1>
    <p class="small muted">{{ __('site.batch.custom_fields') }}</p>
</div>

<div class="card mt-4">
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>{{ __('site.admin.attribute_key') }}</th>
                    <th>{{ __('site.admin.attribute_usage') }}</th>
                    <th>{{ __('site.admin.label_ar') }}</th>
                    <th>{{ __('site.admin.label_en') }}</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($definitions as $row)
                    <tr>
                        <td><code>{{ $row['definition']->key }}</code></td>
                        <td>{{ $row['usage'] }}</td>
                        <td colspan="3">
                            <form method="post" action="{{ route('admin.attributes.promote', $row['definition']) }}" class="row">
                                @csrf @method('PATCH')
                                <input type="text" name="label_ar" value="{{ $row['definition']->label_ar }}" maxlength="120" dir="auto">
                                <input type="text" name="label_en" value="{{ $row['definition']->label_en }}" maxlength="120">
                                <input type="text" name="unit" value="{{ $row['definition']->unit }}" maxlength="40" placeholder="{{ __('site.batch.unit') }}">
                                <button class="btn btn-ghost btn-sm" type="submit">{{ __('site.admin.promote') }}</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
