@inject('settings', \App\Services\Settings::class)
@if ($settings->on('alcohol_guide'))
    <section class="card mt-4" aria-labelledby="alcohol-guide-title">
        <h2 id="alcohol-guide-title" style="margin-block-start:0">{{ __('site.alcohol.guide.title') }}</h2>
        <p class="small muted" style="max-width:70ch;margin-block-start:.3rem">{{ __('site.alcohol.guide.intro') }}</p>

        <div class="grid grid-3 mt-3">
            @foreach (['uses', 'dilution', 'safety'] as $part)
                <div>
                    <h3 style="margin-block-start:0">{{ __('site.alcohol.guide.'.$part.'_title') }}</h3>
                    <ul class="small" style="padding-inline-start:1.1rem;margin:0">
                        @foreach (__('site.alcohol.guide.'.$part) as $item)
                            <li style="margin-block-end:.6rem">
                                <span dir="auto">{{ $item['text'] }}</span>
                                <span class="tiny muted" style="display:block;margin-block-start:.15rem">
                                    {{ __('site.alcohol.guide.source') }}: {{ $item['source'] }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>
    </section>
@endif
