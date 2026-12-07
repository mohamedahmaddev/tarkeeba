@extends('layouts.admin')

@section('title', __('site.admin.users'))

@section('admin')
<form class="filter-bar" method="get" action="{{ route('admin.users.index') }}">
    <div class="field">
        <label for="q">{{ __('site.filters.q') }}</label>
        <input id="q" type="search" name="q" value="{{ $term }}">
    </div>
    <button class="btn btn-ghost" type="submit">{{ __('site.actions.search') }}</button>
</form>

<div class="table-wrap">
    <table class="table">
        <thead>
            <tr>
                <th>{{ __('site.auth.name') }}</th>
                <th>{{ __('site.person.reputation') }}</th>
                <th>{{ __('site.formula.plural') }}</th>
                <th>{{ __('site.formula.status') }}</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @foreach ($users as $user)
                <tr>
                    <td>
                        <a href="{{ $user->url() }}">{{ $user->name }}</a>
                        <div class="tiny muted">{{ '@'.$user->username }} · {{ $user->email }}</div>
                    </td>
                    <td>{{ $user->reputation }}</td>
                    <td>{{ $user->formulas_count }}</td>
                    <td>
                        @if ($user->isBanned())
                            <span class="chip chip-danger tiny">{{ __('site.admin.banned') }}</span>
                        @else
                            <span class="chip chip-ok tiny">{{ __('site.admin.active') ?? 'active' }}</span>
                        @endif
                    </td>
                    <td>
                        @if ($user->isBanned())
                            <form method="post" action="{{ route('admin.users.unban', $user) }}">
                                @csrf @method('PATCH')
                                <button class="btn btn-ghost btn-sm" type="submit">{{ __('site.admin.unban') }}</button>
                            </form>
                        @else
                            <form method="post" action="{{ route('admin.users.ban', $user) }}" class="row" style="gap:.3rem">
                                @csrf @method('PATCH')
                                <input type="text" name="reason" placeholder="{{ __('site.admin.ban_reason') }}" maxlength="160" style="max-width:180px">
                                <button class="btn btn-danger btn-sm" type="submit">{{ __('site.admin.ban') }}</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

<x-pagination :paginator="$users" />
@endsection
