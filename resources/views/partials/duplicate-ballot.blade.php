@inject('ballots', \App\Services\DuplicateBallots::class)
@if ($ballots->allowed(auth()->user(), $question))
    @if ($ballots->hasBallot(auth()->user(), $question))
        <p class="small muted mt-2">{{ __('site.duplicate_ballots.recorded') }}</p>
    @else
        <details class="mt-2">
            <summary>{{ __($question->isDuplicate() ? 'site.duplicate_ballots.reopen' : 'site.duplicate_ballots.close') }}</summary>
            <form method="post" action="{{ route('duplicate-ballots.store', $question) }}" class="stack-sm mt-2">
                @csrf
                <input type="hidden" name="action" value="{{ $question->isDuplicate() ? 'reopen' : 'close' }}">
                <p class="small muted">{{ __('site.duplicate_ballots.rule', ['count' => $ballots::QUORUM]) }}</p>
                @unless ($question->isDuplicate())
                    <label for="ballot-canonical">{{ __('site.duplicate_ballots.canonical') }}</label>
                    <input id="ballot-canonical" name="canonical" type="text" dir="ltr" list="ballot-candidates" maxlength="200" required>
                    <datalist id="ballot-candidates">
                        @foreach ($duplicateCandidates as $row)
                            <option value="{{ $row['question']->slug }}">{{ $row['question']->title }}</option>
                        @endforeach
                    </datalist>
                @endunless
                <div><button type="submit" class="btn btn-plain btn-sm">{{ __('site.duplicate_ballots.vote') }}</button></div>
            </form>
        </details>
    @endif
@endif
