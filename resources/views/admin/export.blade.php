@extends('layouts.admin')

@section('title', __('site.admin.export'))

@section('admin')
@if (session('status'))
    <div class="notice notice-soft" style="white-space:pre-line">{{ session('status') }}</div>
@endif

<div class="row" style="gap:1rem;flex-wrap:wrap">
    <div class="stat"><b>{{ number_format($counts['questions']) }}</b><span>{{ __('site.admin.questions') }}</span></div>
    <div class="stat"><b>{{ number_format($counts['answers']) }}</b><span>{{ __('site.admin.answers_word') }}</span></div>
</div>

<p class="small muted mt-2" style="max-width:70ch">{{ __('site.admin.export_intro') }}</p>

<div class="card mt-3">
    <h3>{{ __('site.admin.export_download') }}</h3>
    <div class="row" style="gap:.5rem;flex-wrap:wrap">
        <a class="btn btn-gold" href="{{ route('admin.export.questions-json') }}">{{ __('site.admin.export_json') }}</a>
        <a class="btn" href="{{ route('admin.export.questions-csv') }}">{{ __('site.admin.export_questions_csv') }}</a>
        <a class="btn" href="{{ route('admin.export.answers-csv') }}">{{ __('site.admin.export_answers_csv') }}</a>
    </div>

    <form method="post" action="{{ route('admin.export.store') }}" class="mt-3">
        @csrf
        <button class="btn" type="submit">{{ __('site.admin.export_now') }}</button>
        <p class="tiny muted" style="margin:.4rem 0 0;max-width:60ch">{{ __('site.admin.export_now_hint') }}</p>
    </form>
</div>

<div class="card mt-3">
    <h3>{{ __('site.admin.export_files') }}</h3>
    <p class="tiny muted" style="margin:.2rem 0 .8rem">{{ __('site.admin.export_daily_note') }}</p>

    @if ($files === [])
        <p class="small muted" style="margin:0">{{ __('site.admin.export_no_files') }}</p>
    @else
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>{{ __('site.admin.export_file') }}</th>
                        <th>{{ __('site.admin.export_kind') }}</th>
                        <th>{{ __('site.admin.export_size') }}</th>
                        <th>{{ __('site.admin.export_when') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($files as $file)
                        <tr>
                            <td dir="ltr" style="font-family:monospace">{{ $file['name'] }}</td>
                            <td>{{ $file['kind'] === 'database' ? __('site.admin.export_kind_db') : __('site.admin.export_kind_json') }}</td>
                            <td>{{ number_format(max(1, (int) round($file['bytes'] / 1024))) }} KB</td>
                            <td>{{ \Illuminate\Support\Carbon::createFromTimestamp($file['at'])->format('Y-m-d H:i') }}</td>
                            <td><a class="small" href="{{ route('admin.export.download', $file['name']) }}">{{ __('site.admin.export_download_one') }}</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
