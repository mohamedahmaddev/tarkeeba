@extends('layouts.admin')

@section('title', __('site.admin.reports'))

@section('admin')
<div class="row">
    @foreach (['open', 'resolved', 'dismissed', 'all'] as $tab)
        <a class="chip {{ $status === $tab ? 'chip-gold' : '' }}" href="{{ route('admin.reports.index', ['status' => $tab]) }}">{{ $tab }}</a>
    @endforeach
</div>

<div class="table-wrap mt-2">
    <table class="table">
        <thead>
            <tr>
                <th>{{ __('site.report.item') }}</th>
                <th>{{ __('site.report.reason') }}</th>
                <th>{{ __('site.report.details') }}</th>
                <th>{{ __('site.admin.users') }}</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($reports as $report)
                @php($item = $report->reportable)
                <tr>
                    <td class="small">
                        @if ($item === null)
                            <span class="muted">—</span>
                        @elseif ($item instanceof \App\Models\Answer)
                            <a href="{{ $item->url() }}">{{ __('site.report.answer_on') }}: {{ \Illuminate\Support\Str::limit($item->question?->title ?? '#'.$item->getKey(), 60) }}</a>
                        @elseif (method_exists($item, 'url'))
                            <a href="{{ $item->url() }}">{{ \Illuminate\Support\Str::limit($item->title ?? $item->name ?? '#'.$item->getKey(), 60) }}</a>
                        @else
                            {{ \Illuminate\Support\Str::limit($item->title ?? $item->name ?? '#'.$item->getKey(), 60) }}
                        @endif
                    </td>
                    <td class="small">
                        {{ __('site.report.reasons.'.$report->reason) }}
                        @if ($report->community_action)
                            <div class="tiny muted">{{ __('site.community_review.title') }}: {{ __('site.community_review.'.$report->community_action) }}</div>
                        @endif
                    </td>
                    <td class="small muted">{{ \Illuminate\Support\Str::limit($report->details, 120) }}</td>
                    <td class="small">{{ $report->user?->name }}</td>
                    <td>
                        <div class="row" style="gap:.3rem">
                            <form method="post" action="{{ route('admin.reports.handle', $report) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="resolved">
                                <button class="btn btn-ghost btn-sm" type="submit">{{ __('site.admin.resolve') }}</button>
                            </form>
                            <form method="post" action="{{ route('admin.reports.handle', $report) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="dismissed">
                                <button class="btn btn-plain btn-sm" type="submit">{{ __('site.admin.dismiss') }}</button>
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

<x-pagination :paginator="$reports" />
@endsection
