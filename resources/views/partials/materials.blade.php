<section class="mt-4">
    <div class="section-head">
        <h2>{{ __('site.materials.title') }}</h2>
        <a class="small" href="{{ route('pages.credits') }}">{{ __('site.materials.credits') }} <x-icon name="chevron" :size="14" /></a>
    </div>
    <div class="materials">
        @foreach (config('images.materials') as $item)
            @php $label = app()->getLocale() === 'en' ? $item['en'] : $item['ar']; @endphp
            <figure class="material">
                <img src="{{ $item['image'] }}" alt="{{ $label }}" width="640" height="480" loading="lazy" decoding="async">
                <figcaption>{{ $label }}</figcaption>
            </figure>
        @endforeach
    </div>
</section>
