@extends('layouts.admin')

@section('title', __('site.admin.formulas'))

@section('admin')
<div class="row">
    @foreach (['pending', 'published', 'hidden'] as $tab)
        <a class="chip {{ $status === $tab ? 'chip-gold' : '' }}" href="{{ route('admin.formulas.index', ['status' => $tab]) }}">
            {{ __('site.formula.status_'.$tab) }}
        </a>
    @endforeach
</div>

<div class="table-wrap mt-2">
    <table class="table">
        <thead>
            <tr>
                <th>{{ __('site.formula.title') }}</th>
                <th>{{ __('site.formula.author') }}</th>
                <th>{{ __('site.formula.section') }}</th>
                <th>{{ __('site.formula.status') }}</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($formulas as $formula)
                <tr>
                    <td><a href="{{ $formula->url() }}">{{ $formula->title }}</a></td>
                    <td class="small">{{ $formula->author?->name }}</td>
                    <td class="small muted">{{ $formula->section?->name() }}</td>
                    <td><span class="chip tiny">{{ __('site.formula.status_'.$formula->status) }}</span></td>
                    <td>
                        <div class="row" style="gap:.3rem">
                            @if ($formula->status !== 'published')
                                <form method="post" action="{{ route('admin.formulas.status', $formula) }}">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="status" value="published">
                                    <button class="btn btn-ghost btn-sm" type="submit">{{ __('site.admin.publish') }}</button>
                                </form>
                            @endif
                            @if ($formula->status !== 'hidden')
                                <form method="post" action="{{ route('admin.formulas.status', $formula) }}">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="status" value="hidden">
                                    <button class="btn btn-plain btn-sm" type="submit">{{ __('site.admin.hide') }}</button>
                                </form>
                            @endif
                            <form method="post" action="{{ route('admin.formulas.destroy', $formula) }}" onsubmit="return confirm('{{ __('site.actions.confirm') }}')">
                                @csrf @method('DELETE')
                                <button class="btn btn-danger btn-sm" type="submit">{{ __('site.actions.delete') }}</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="small muted">{{ __('site.admin.no_pending') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<x-pagination :paginator="$formulas" />
@endsection
