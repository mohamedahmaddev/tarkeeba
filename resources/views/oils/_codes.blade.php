@php
    $needle = $oil->name.' '.($oil->inspired_by ?? '');
    $codeLinks = \App\Models\PerfumeCode::query()
        ->orderBy('position')
        ->get()
        ->filter(fn ($code) => $code->name !== '' && mb_strpos($needle, $code->name) !== false)
        ->take(3);
@endphp
<section class="card mt-4">
    <div class="section-head">
        <h2>{{ __('codes.title') }}</h2>
    </div>
    @if ($codeLinks->isNotEmpty())
        <p class="small" style="margin:0">{{ __('codes.labels.code') }}:</p>
        <div class="row mt-2" style="gap:.4rem;flex-wrap:wrap">
            @foreach ($codeLinks as $code)
                <a class="chip chip-gold" href="{{ $code->url() }}">{{ $code->name() }}</a>
            @endforeach
        </div>
    @endif
    <p class="small mt-2"><a href="{{ route('codes.index') }}">{{ __('codes.labels.all') }}</a></p>
</section>
