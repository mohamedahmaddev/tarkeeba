@inject('settings', \App\Services\Settings::class)
{{-- A row nobody has described yet. The page says so instead of showing a
     gap, and a member can send a description straight into the review queue. --}}
<div class="notice" role="note" style="margin-block-start:1rem">
    <div>
        <strong>{{ __('site.oil.blank.title') }}</strong>
        <p class="small" style="margin:.35rem 0 0" dir="auto">{{ __('site.oil.blank.body') }}</p>
        @if ($oil->inspired_by)
            <p class="small" style="margin:.35rem 0 0">
                {{ __('site.oil.blank.original') }}:
                <span dir="auto">{{ $oil->inspired_by }}</span>
            </p>
        @endif
    </div>
</div>

@auth
    @if ($settings->on('oil_description_form'))
        <details class="report-box mt-2">
            <summary class="btn btn-plain btn-sm">{{ __('site.oil.blank.submit') }}</summary>
            <form method="post" action="{{ route('reports.store', ['type' => 'oil', 'id' => $oil->id]) }}" class="stack-sm mt-2">
                @csrf
                <input type="hidden" name="reason" value="description">
                <p class="small muted" style="margin:0" dir="auto">{{ __('site.oil.blank.hint') }}</p>
                <label class="small" for="oil-description-{{ $oil->id }}">{{ __('site.report.details') }}</label>
                <textarea id="oil-description-{{ $oil->id }}" name="details" rows="4" maxlength="1000" required></textarea>
                <button class="btn btn-gold btn-sm" type="submit">{{ __('site.oil.blank.submit') }}</button>
            </form>
        </details>
    @endif
@endauth
