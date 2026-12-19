<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Import\Qa\AdminPasteParser;
use App\Import\Qa\AuthorPicker;
use App\Import\Qa\CommentImporter;
use App\Import\Qa\DuplicateFinder;
use App\Import\Qa\ImportReport;
use App\Import\Qa\QaImportRun;
use App\Import\Qa\RecordValidator;
use App\Import\Qa\SafetyAnswerWriter;
use App\Models\Answer;
use App\Models\Question;
use App\Services\QuestionDuplicates;
use App\Services\Slugger;
use App\Support\PhonePriceGuard;
use App\Support\SearchText;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Questions and answers from the panel. Nothing here writes a row on its own:
 * the form is turned into the same record a corpus file holds, and the run
 * behind `qa:import` writes it. So the panel and the deploy agree on the
 * licence, the source line, the duplicate check and the team account.
 */
class QuestionAdminController extends Controller
{
    /** Where a question written by the team points as its source. */
    private const SITE = 'https://tarkeeba.alwaysdata.net';

    private const LICENCES = ['all-rights-reserved', 'cc-by', 'cc-by-sa', 'cc0', 'public-domain'];

    public function index(Request $request): View
    {
        return view('admin.questions', $this->listing($request));
    }

    public function create(): View
    {
        return view('admin.question-form', [
            'question' => null,
            'licences' => self::LICENCES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'min:10', 'max:200'],
            'body' => ['nullable', 'string', 'max:4000'],
            'tags' => ['nullable', 'string', 'max:300'],
            'source_url' => ['nullable', 'url:https', 'max:500'],
            'source_label' => ['nullable', 'string', 'max:200'],
            'licence' => ['required', 'string', 'in:'.implode(',', self::LICENCES)],
            'wording' => ['required', 'string', 'in:paraphrase,verbatim'],
            'answers' => ['nullable', 'string', 'max:8000'],
            'safety_answer' => ['nullable', 'string', 'max:2000'],
        ]);

        $record = $this->record($data);

        if (($record['answers'] ?? []) === [] && ($record['safety_answer'] ?? '') === '') {
            return back()->withInput()->withErrors(['answers' => __('site.admin.needs_answer')]);
        }

        $reserved = $this->reserve($record);
        $report = $this->run([$record], 'admin');

        if ($report->created === 0 && $report->updated === 0 && $report->unchanged === 0) {
            $reserved?->delete();

            return back()->withInput()->withErrors(['title' => $this->problems($report)]);
        }

        return redirect()
            ->route('admin.questions.index')
            ->with('status', $this->summary($report, $reserved === null ? 0 : 1).$this->problems($report, true));
    }

    public function import(Request $request): View|RedirectResponse
    {
        $data = $request->validate([
            'paste' => ['required', 'string', 'max:200000'],
            'mode' => ['required', 'string', 'in:preview,run'],
        ]);

        $parsed = app(AdminPasteParser::class)->parse($data['paste']);
        $records = array_map(fn (array $record) => $this->withSource($record), $parsed['records']);

        if ($records === []) {
            return back()->withInput()->withErrors(['paste' => __('site.admin.nothing_parsed')]);
        }

        $report = $this->run($records, 'admin-import', $data['mode'] === 'preview');

        if ($data['mode'] === 'run') {
            foreach ($records as $record) {
                $this->reserve($record);
            }

            return redirect()
                ->route('admin.questions.index')
                ->with('status', $this->summary($report).$this->problems($report, true));
        }

        return view('admin.questions', $this->listing($request) + [
            'paste' => $data['paste'],
            'preview' => [
                'report' => $report,
                'errors' => $parsed['errors'],
                'titles' => array_map(fn (array $record) => (string) ($record['title'] ?? ''), $records),
            ],
        ]);
    }

    public function storeAnswer(Request $request, Question $question): RedirectResponse
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'min:2', 'max:4000'],
        ]);

        $wording = in_array($question->wording, ['verbatim', 'quoted'], true) ? $question->wording : 'paraphrase';
        $licence = $question->licence ?: 'all-rights-reserved';

        // The answers already on the question go in front of the new one: the
        // run rewrites an answer it finds in the same position, so a record
        // holding only the new text would correct the first answer instead of
        // adding one.
        $answers = $question->answers()
            ->where('is_safety', false)
            ->orderBy('id')
            ->get()
            ->map(fn (Answer $answer) => [
                'body' => $answer->body,
                'wording' => $answer->wording ?: $wording,
                'licence' => $answer->licence ?: $licence,
            ])
            ->all();

        $answers[] = ['body' => trim($data['body']), 'wording' => $wording, 'licence' => $licence];

        $record = [
            'title' => $question->title,
            'body' => $question->body,
            'source_url' => $question->source_url,
            'source_label' => $question->source_label,
            'source_platform' => $question->source_platform,
            'licence' => $licence,
            'wording' => $wording,
            'tags' => $question->tags()->pluck('name')->all(),
            'answers' => $answers,
        ];

        // The batch is the one the question already belongs to, so adding an
        // answer never looks like a newer file replacing the thread's answers.
        $report = $this->run([$record], $question->import_batch ?: 'admin');

        return back()->with('status', $this->summary($report).$this->problems($report, true));
    }

    public function destroy(Question $question): RedirectResponse
    {
        foreach ($question->answers()->get() as $answer) {
            $answer->comments()->delete();
            $answer->delete();
        }

        $question->comments()->delete();
        $question->delete();

        return redirect()
            ->route('admin.questions.index')
            ->with('status', __('site.admin.qa_deleted'));
    }

    public function destroyAnswer(Answer $answer): RedirectResponse
    {
        $question = $answer->question;

        $answer->comments()->delete();
        $answer->delete();

        if ($question !== null) {
            $question->forceFill([
                'answers_count' => $question->answers()->count(),
                'last_activity_at' => $question->answers()->max('created_at') ?? $question->created_at,
            ])->save();
        }

        return back()->with('status', __('site.admin.qa_deleted'));
    }

    /** @return array<string, mixed> */
    private function listing(Request $request): array
    {
        $search = trim((string) $request->query('q'));

        $questions = Question::query()
            ->with('user')
            ->when($search !== '', fn ($query) => $query->where(function ($inner) use ($search): void {
                $inner->where('title', 'like', '%'.$search.'%')
                    ->orWhere('body', 'like', '%'.$search.'%');
            }))
            ->when($request->boolean('unanswered'), fn ($query) => $query->where('answers_count', 0))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return [
            'questions' => $questions,
            'search' => $search,
            'unanswered' => $request->boolean('unanswered'),
            'totals' => [
                'questions' => Question::query()->count(),
                'answers' => Answer::query()->count(),
                'unanswered' => Question::query()->where('answers_count', 0)->count(),
            ],
            'licences' => self::LICENCES,
        ];
    }

    /** @param  array<string, mixed>  $data */
    private function record(array $data): array
    {
        $wording = (string) $data['wording'];
        $licence = (string) $data['licence'];
        $title = trim((string) $data['title']);

        $answers = [];

        foreach (preg_split('/\R/u', (string) ($data['answers'] ?? '')) ?: [] as $line) {
            $line = trim(preg_replace('/^[-•]\s*/u', '', trim($line)) ?? '');

            if ($line === '') {
                continue;
            }

            $answers[] = ['body' => $line, 'wording' => $wording, 'licence' => $licence];
        }

        return $this->withSource([
            'title' => $title,
            'body' => trim((string) ($data['body'] ?? '')) ?: $title,
            'tags' => array_values(array_filter(array_map(
                fn (string $tag) => trim($tag),
                preg_split('/[,،]/u', (string) ($data['tags'] ?? '')) ?: []
            ), fn (string $tag) => $tag !== '')),
            'source_url' => trim((string) ($data['source_url'] ?? '')),
            'source_label' => trim((string) ($data['source_label'] ?? '')),
            'licence' => $licence,
            'wording' => $wording,
            'answers' => $answers,
            'safety_answer' => trim((string) ($data['safety_answer'] ?? '')),
        ]);
    }

    /**
     * A question with no link of its own is the team's own writing: its source
     * line says so, and it points at the question it became, so every record
     * still has one link that is its own.
     *
     * @param  array<string, mixed>  $record
     * @return array<string, mixed>
     */
    private function withSource(array $record): array
    {
        $url = trim((string) ($record['source_url'] ?? ''));

        if ($url !== '') {
            return $this->defaults($record);
        }

        $title = trim((string) ($record['title'] ?? ''));
        $slug = app(Slugger::class)->unique($title, Question::class);

        $record['source_url'] = self::SITE.'/questions/'.$slug;
        $record['source_label'] = trim((string) ($record['source_label'] ?? '')) ?: __('site.admin.team_source');

        return $this->defaults($record);
    }

    /**
     * A second question from one link is legitimate: one article answers more
     * than one question. The corpus rule is one link one question, so the run
     * would adopt the older question and rewrite it. Writing this question's
     * row first gives it its own key, and the run then finds it by its title
     * instead of taking over the question that was already there.
     *
     * @param  array<string, mixed>  $record
     */
    private function reserve(array $record): ?Question
    {
        $url = trim((string) ($record['source_url'] ?? ''));
        $title = trim((string) ($record['title'] ?? ''));

        if ($url === '' || $title === '') {
            return null;
        }

        $onLink = Question::query()->where('source_url', $url)->get(['id', 'title']);

        if ($onLink->isEmpty() || $onLink->contains(fn (Question $question) => $question->title === $title)) {
            return null;
        }

        $account = (new AuthorPicker())->importAccount();

        return Question::query()->create([
            'user_id' => $account->id,
            'title' => $title,
            'slug' => app(Slugger::class)->unique($title, Question::class),
            'body' => trim((string) ($record['body'] ?? '')) ?: $title,
            'source_url' => $url,
            'source_label' => trim((string) ($record['source_label'] ?? '')) ?: null,
            'source_platform' => trim((string) ($record['source_platform'] ?? '')) ?: null,
            'published_at' => trim((string) ($record['published_at'] ?? '')) ?: null,
            'licence' => trim((string) ($record['licence'] ?? '')) ?: null,
            'wording' => (string) ($record['wording'] ?? 'paraphrase'),
            'import_key' => hash('sha256', SearchText::normalize($url).'|'.SearchText::normalize($title)),
            'import_batch' => 'admin',
            'status' => 'published',
            'is_seeded' => true,
            'last_activity_at' => now(),
        ]);
    }

    /**
     * What a pasted record leaves out: every record carries a licence, and the
     * wording is the site's own words unless it says it was copied.
     *
     * @param  array<string, mixed>  $record
     * @return array<string, mixed>
     */
    private function defaults(array $record): array
    {
        $record['licence'] = trim((string) ($record['licence'] ?? '')) ?: 'all-rights-reserved';

        $wording = strtolower(trim((string) ($record['wording'] ?? '')));
        $record['wording'] = in_array($wording, ['verbatim', 'quoted'], true) ? $wording : 'paraphrase';

        return $record;
    }

    /** @param  array<int, array<string, mixed>>  $records */
    private function run(array $records, string $batch, bool $dry = false): ImportReport
    {
        $report = new ImportReport();
        $authors = new AuthorPicker();
        $comments = new CommentImporter($report, $authors);

        $run = new QaImportRun(
            $report,
            new RecordValidator($report, $comments, app(PhonePriceGuard::class), true, false),
            new DuplicateFinder($report, app(QuestionDuplicates::class)),
            $comments,
            new SafetyAnswerWriter($report),
            $authors,
            app(Slugger::class),
        );

        $run->run($records, $dry, $batch);

        return $report;
    }

    private function summary(ImportReport $report, int $reserved = 0): string
    {
        return implode(' · ', [
            __('site.admin.qa_created', ['count' => $report->created + $reserved]),
            __('site.admin.qa_updated', ['count' => $report->updated + $report->unchanged]),
            __('site.admin.qa_rejected', ['count' => $report->rejected]),
            __('site.admin.qa_answers_created', ['count' => $report->answersCreated]),
            __('site.admin.qa_answers_updated', ['count' => $report->answersUpdated]),
        ]);
    }

    private function problems(ImportReport $report, bool $asText = false): string
    {
        if ($report->problems === []) {
            return '';
        }

        $text = implode("\n", array_slice($report->problems, 0, 10));

        return $asText ? "\n\n".$text : $text;
    }
}
