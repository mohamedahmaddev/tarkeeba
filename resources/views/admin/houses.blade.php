@extends('layouts.admin')

@section('title', __('site.admin.houses'))

@section('admin')
<div class="table-wrap">
    <table class="table">
        <thead>
            <tr>
                <th>{{ __('site.house.name') }}</th>
                <th>{{ __('site.house.country') }}</th>
                <th>{{ __('site.oil.offers_count') }}</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @foreach ($houses as $house)
                <tr>
                    <td>
                        <a href="{{ $house->url() }}">{{ $house->displayName() }}</a>
                        @if ($house->is_verified)<span class="chip chip-ok tiny">{{ __('site.house.verified') }}</span>@endif
                    </td>
                    <td class="small muted">{{ $house->country }}</td>
                    <td>{{ $house->offers_count }}</td>
                    <td>
                        <div class="row" style="gap:.3rem">
                            <form method="post" action="{{ route('admin.houses.verify', $house) }}">
                                @csrf @method('PATCH')
                                <button class="btn btn-ghost btn-sm" type="submit">{{ __('site.house.verified') }}</button>
                            </form>
                            <form method="post" action="{{ route('admin.houses.destroy', $house) }}" onsubmit="return confirm('{{ __('site.actions.confirm') }}')">
                                @csrf @method('DELETE')
                                <button class="btn btn-danger btn-sm" type="submit">{{ __('site.actions.delete') }}</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

<x-pagination :paginator="$houses" />
@endsection
