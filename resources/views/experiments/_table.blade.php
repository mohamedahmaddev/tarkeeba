<div class="table-wrap">
    <table class="table">
        <thead>
            <tr>
                <th>{{ __('site.batch.label') }}</th>
                <th>{{ __('site.roles.oil') }} %</th>
                <th>{{ __('site.roles.alcohol') }} %</th>
                <th>{{ __('site.batch.alcohol_abv') }}</th>
                <th>{{ __('site.batch.rest_days') }}</th>
                <th>{{ __('site.observation.longevity') }}</th>
                <th>{{ __('site.observation.verdict') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($batches as $batch)
                <tr>
                    <td><a href="{{ $batch->url() }}">{{ $batch->labelText() }}</a></td>
                    <td>{{ $batch->oilSharePercent() !== null ? rtrim(rtrim(number_format((float) $batch->oilSharePercent(), 2), '0'), '.').'%' : __('site.misc.not_set') }}</td>
                    <td>{{ $batch->alcoholSharePercent() !== null ? rtrim(rtrim(number_format((float) $batch->alcoholSharePercent(), 2), '0'), '.').'%' : __('site.misc.not_set') }}</td>
                    <td>{{ $batch->alcohol_abv !== null ? $batch->alcohol_abv.'%' : __('site.misc.not_set') }}</td>
                    <td>{{ $batch->rest_days ?? __('site.misc.not_set') }}</td>
                    <td>{{ $batch->observations->last()?->longevity_hours ?? __('site.misc.not_set') }}</td>
                    <td class="small" dir="auto">{{ \Illuminate\Support\Str::limit($batch->observations->last()?->verdict, 90) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
