@props(['question'])
@auth
    @php
        $following = \App\Models\QuestionFollow::query()
            ->where('user_id', auth()->id())
            ->where('question_id', $question->id)
            ->exists();
    @endphp
    <form method="post" action="{{ route('question-follows.toggle', $question) }}" class="inline">
        @csrf
        <button class="btn btn-sm {{ $following ? 'btn-plain' : 'btn-ghost' }}" type="submit" aria-pressed="{{ $following ? 'true' : 'false' }}">
            <x-icon :name="$following ? 'check' : 'plus'" :size="15" />
            {{ $following ? __('site.follow.question_following') : __('site.follow.question_follow') }}
        </button>
    </form>
@endauth
