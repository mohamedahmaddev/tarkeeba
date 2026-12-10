{{--
    The member-side report form. It is a switch in إعدادات الموقع, so it can be
    pulled without a deploy if it is ever abused.
--}}
@inject('settings', \App\Services\Settings::class)
@auth
    @if ($settings->on('report_button'))
        <details class="report-box">
            <summary class="small muted">{{ __('site.report.button') }}</summary>
            <form method="post" action="{{ route('reports.store', ['type' => $type, 'id' => $id]) }}" class="report-form">
                @csrf
                <label class="small" for="report-reason-{{ $type }}-{{ $id }}">{{ __('site.report.reason') }}</label>
                <select id="report-reason-{{ $type }}-{{ $id }}" name="reason" required>
                    @foreach (collect(__('site.report.reasons'))->except('description') as $reasonKey => $reasonLabel)
                        <option value="{{ $reasonKey }}">{{ $reasonLabel }}</option>
                    @endforeach
                </select>
                <textarea name="details" rows="2" maxlength="1000" dir="auto" placeholder="{{ __('site.report.details') }}"></textarea>
                <button class="btn btn-sm btn-ghost" type="submit">{{ __('site.report.send') }}</button>
            </form>
        </details>
    @endif
@endauth
