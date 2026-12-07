@props(['question'])
<article class="qa-row">
    <div class="qa-row-stats">
        <div class="qa-stat {{ $question->answers_count > 0 ? 'is-answered' : '' }}">
            <strong>{{ $question->answers_count }}</strong>
            <span>{{ __('qa.show.answers') }}</span>
        </div>
        <div class="qa-stat">
            <strong>{{ $question->votes_count }}</strong>
            <span>{{ __('qa.index.stat_questions') === 'questions' ? 'votes' : 'تصويت' }}</span>
        </div>
        <div class="qa-stat">
            <strong>{{ $question->views }}</strong>
            <span>{{ __('qa.index.stat_questions') === 'questions' ? 'views' : 'مشاهدة' }}</span>
        </div>
    </div>
    <div class="qa-row-body">
        <h3 class="qa-row-title">
            <a href="{{ $question->url() }}" dir="auto">{{ $question->title }}</a>
            @if ($question->is_seeded)
                <span class="chip chip-soft">{{ __('qa.show.sample_notice') === '' ? 'sample' : 'sample' }}</span>
            @endif
            @if ($question->user?->is_team)
                <span class="chip chip-gold" title="{{ __('site.team.tooltip') }}">{{ __('site.team.chip') }}</span>
            @endif
            @if ($question->accepted_answer_id)
                <span class="chip chip-ok"><x-icon name="check" :size="12" /> {{ __('qa.show.accepted_chip') }}</span>
            @endif
        </h3>
        <p class="qa-row-excerpt" dir="auto">{{ $question->excerpt(160) }}</p>
        <div class="row" style="gap:.4rem">
            @foreach ($question->tags as $tag)
                <x-tag-chip :tag="$tag" />
            @endforeach
        </div>
    </div>
</article>
