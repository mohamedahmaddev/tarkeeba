<?php

namespace App\Console\Commands;

use App\Models\Answer;
use App\Models\Question;
use App\Models\Tag;
use App\Models\User;
use App\Services\QuestionDuplicates;
use App\Services\Slugger;
use App\Support\SearchText;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Import perfume questions with their answers, sources, licences and tags.
 *
 * Two rules are enforced rather than trusted to the file:
 *  - every record carries a licence, so a batch can be audited later;
 *  - verbatim text is only accepted from a source whose licence allows reuse,
 *    because the site writes answers in its own words otherwise.
 *
 * A commenter's name is not imported: the comment link already says who said
 * it, and the person never agreed to appear on the site. --keep-names keeps a
 * name that the source itself published, and the record's alias flag travels
 * with it either way.
 *
 * Re-running is safe: rows are matched on a key built from the source and the
 * text, so the same record updates instead of duplicating.
 */
class ImportQa extends Command
{
    protected $signature = 'qa:import {file : JSON file of records} {--dry-run} {--batch=import} {--limit=0} {--keep-names}';

    protected $description = 'Import questions and answers from a JSON corpus, idempotently';

    /** Licences that allow the text to be shown as it was written. */
    private const REUSE_LICENCES = ['cc-by', 'cc-by-sa', 'cc0', 'public-domain', 'pd'];

    private int $created = 0;

    private int $updated = 0;

    private int $unchanged = 0;

    private int $rejected = 0;

    private int $answersCreated = 0;

    private int $answersUpdated = 0;

    /** @var array<int, string> */
    private array $problems = [];

    public function handle(): int
    {
        $path = (string) $this->argument('file');

        if (! is_file($path)) {
            $this->error('File not found: '.$path);

            return self::FAILURE;
        }

        $decoded = json_decode((string) file_get_contents($path), true);

        if (! is_array($decoded)) {
            $this->error('The file is not valid JSON.');

            return self::FAILURE;
        }

        $records = match (true) {
            array_is_list($decoded) => $decoded,
            isset($decoded['records']) && is_array($decoded['records']) => $decoded['records'],
            isset($decoded['title']) || isset($decoded['answers']) => [$decoded],
            default => [],
        };

        if (! is_array($records) || $records === []) {
            $this->error('No records found under "records".');

            return self::FAILURE;
        }

        $dry = (bool) $this->option('dry-run');
        $batch = Str::limit((string) $this->option('batch'), 60, '');
        $limit = (int) $this->option('limit');
        $duplicates = app(QuestionDuplicates::class);
        $slugger = app(Slugger::class);
        $account = $dry ? null : $this->importAccount();

        foreach ($records as $index => $record) {
            if ($limit > 0 && $index >= $limit) {
                break;
            }

            $clean = $this->validate($record, $index);

            if ($clean === null) {
                $this->rejected++;

                continue;
            }

            $key = $this->questionKey($clean);
            $existing = Question::query()->where('import_key', $key)->first();

            if ($existing === null) {
                $near = $duplicates->forTitle($clean['title']);
                if ($near->isNotEmpty()) {
                    $this->problems[] = sprintf(
                        'record %d: close to the published question «%s» (%s)',
                        $index,
                        $near->first()['question']->title,
                        $near->first()['question']->slug
                    );
                }
            }

            if ($dry) {
                $existing ? $this->unchangedOrUpdated($existing, $clean) : $this->created++;

                foreach ($clean['answers'] as $answer) {
                    $answerKey = $this->answerKey($key, $answer['body']);
                    $found = $existing?->answers()->where('import_key', $answerKey)->exists();
                    $found ? $this->answersUpdated++ : $this->answersCreated++;
                }

                continue;
            }

            DB::transaction(function () use ($clean, $key, $existing, $account, $batch, $slugger): void {
                if ($existing === null) {
                    $question = Question::query()->create([
                        'user_id' => $account->id,
                        'title' => $clean['title'],
                        'slug' => $slugger->unique($clean['title'], Question::class),
                        'body' => $clean['body'],
                        'asked_by' => $clean['asked_by'],
                        'source_url' => $clean['source_url'],
                        'source_label' => $clean['source_label'],
                        'source_platform' => $clean['source_platform'],
                        'published_at' => $clean['published_at'],
                        'licence' => $clean['licence'],
                        'wording' => $clean['wording'],
                        'import_key' => $key,
                        'import_batch' => $batch,
                        'import_note' => $clean['import_note'],
                        'status' => 'published',
                        'is_seeded' => true,
                        'last_activity_at' => now(),
                    ]);
                    $this->created++;
                } else {
                    $question = $existing;
                    $this->unchangedOrUpdated($question, $clean);
                    $question->fill([
                        'body' => $clean['body'],
                        'asked_by' => $clean['asked_by'],
                        'source_url' => $clean['source_url'],
                        'source_label' => $clean['source_label'],
                        'source_platform' => $clean['source_platform'],
                        'published_at' => $clean['published_at'],
                        'licence' => $clean['licence'],
                        'wording' => $clean['wording'],
                        'import_batch' => $batch,
                        'import_note' => $clean['import_note'],
                    ])->save();
                }

                $this->attachTags($question, $clean['tags']);

                foreach ($clean['answers'] as $answer) {
                    $answerKey = $this->answerKey($key, $answer['body']);
                    $row = Answer::query()->where('import_key', $answerKey)->first();

                    if ($row === null) {
                        $question->answers()->create([
                            'user_id' => $account->id,
                            'body' => $answer['body'],
                            'author_name' => $answer['author_name'],
                            'author_role' => $answer['author_role'],
                            'author_is_alias' => $answer['author_is_alias'],
                            'source_url' => $answer['source_url'] ?? $clean['source_url'],
                            'licence' => $answer['licence'] ?? $clean['licence'],
                            'wording' => $answer['wording'],
                            'import_key' => $answerKey,
                            'is_seeded' => true,
                        ]);
                        $this->answersCreated++;
                    } else {
                        $row->fill([
                            'body' => $answer['body'],
                            'author_name' => $answer['author_name'],
                            'author_role' => $answer['author_role'],
                            'author_is_alias' => $answer['author_is_alias'],
                            'source_url' => $answer['source_url'] ?? $clean['source_url'],
                            'licence' => $answer['licence'] ?? $clean['licence'],
                            'wording' => $answer['wording'],
                        ])->save();
                        $this->answersUpdated++;
                    }
                }

                $question->forceFill([
                    'answers_count' => $question->answers()->count(),
                    'last_activity_at' => $question->answers()->max('created_at') ?? now(),
                ])->save();
            });
        }

        $this->report($dry);

        return self::SUCCESS;
    }

    /** @return array<string, mixed>|null */
    private function validate(mixed $record, int $index): ?array
    {
        if (! is_array($record)) {
            $this->problems[] = "record $index: not an object";

            return null;
        }

        $title = trim((string) ($record['title'] ?? ''));
        $body = trim((string) ($record['body'] ?? ''));
        $url = trim((string) ($record['source_url'] ?? ''));
        $licence = trim((string) ($record['licence'] ?? ''));

        if (mb_strlen($title) < 10 || mb_strlen($title) > 200) {
            $this->problems[] = "record $index: title must be 10 to 200 characters";

            return null;
        }

        if (mb_strlen($body) < 10) {
            $this->problems[] = "record $index: body is too short";

            return null;
        }

        if (filter_var($url, FILTER_VALIDATE_URL) === false || ! str_starts_with($url, 'https://')) {
            $this->problems[] = "record $index: source_url must be an https link";

            return null;
        }

        if ($licence === '') {
            $this->problems[] = "record $index: no licence given, and every record carries one";

            return null;
        }

        $wording = strtolower(trim((string) ($record['wording'] ?? 'paraphrase')));
        $wording = $wording === 'verbatim' ? 'verbatim' : 'paraphrase';

        if ($wording === 'verbatim' && ! $this->licenceAllowsReuse($licence)) {
            $this->problems[] = "record $index: verbatim text under licence «{$licence}», which does not allow reuse";

            return null;
        }

        $askedBy = trim((string) ($record['asked_by'] ?? ''));
        $answers = [];

        foreach ((array) ($record['answers'] ?? []) as $position => $answer) {
            $answerBody = trim((string) ($answer['body'] ?? ''));

            if (mb_strlen($answerBody) < 10) {
                $this->problems[] = "record $index answer $position: body is too short";

                return null;
            }

            $answerWording = strtolower(trim((string) ($answer['wording'] ?? $wording)));
            $answerWording = $answerWording === 'verbatim' ? 'verbatim' : 'paraphrase';
            $answerLicence = trim((string) ($answer['licence'] ?? $licence));

            if ($answerWording === 'verbatim' && ! $this->licenceAllowsReuse($answerLicence)) {
                $this->problems[] = "record $index answer $position: verbatim text under licence «{$answerLicence}»";

                return null;
            }

            $author = trim((string) ($answer['author_name'] ?? ''));

            if ($author !== '' && trim((string) ($answer['source_url'] ?? $url)) === '') {
                $this->problems[] = "record $index answer $position: a name with no link beside it";

                return null;
            }

            // A commenter's name is not imported: the comment link already says
            // who said it, and the person never agreed to be on the site. The
            // record still carries whether that name was an alias, so a name
            // kept in some future case cannot be rendered as a real one.
            if (! $this->option('keep-names')) {
                $author = '';
            }

            $answers[] = [
                'body' => $answerBody,
                'author_name' => $author !== '' ? $author : null,
                'author_is_alias' => (bool) ($answer['author_is_alias'] ?? false),
                'author_role' => trim((string) ($answer['author_role'] ?? '')) ?: null,
                'source_url' => trim((string) ($answer['source_url'] ?? '')) ?: null,
                'licence' => $answerLicence,
                'wording' => $answerWording,
            ];
        }

        if ($answers === []) {
            $this->problems[] = "record $index: no answers";

            return null;
        }

        return [
            'title' => $title,
            'body' => $body,
            'asked_by' => $askedBy !== '' ? $askedBy : null,
            'source_url' => $url,
            'source_label' => trim((string) ($record['source_label'] ?? '')) ?: parse_url($url, PHP_URL_HOST),
            'source_platform' => trim((string) ($record['source_platform'] ?? '')) ?: null,
            'published_at' => trim((string) ($record['published_at'] ?? '')) ?: null,
            'licence' => $licence,
            'wording' => $wording,
            'import_note' => $this->note($record),
            'tags' => array_values(array_filter(array_map(
                fn ($tag) => trim((string) $tag),
                (array) ($record['tags'] ?? [])
            ))),
            'answers' => $answers,
        ];
    }

    /** The record's own caveats: a relative date, comments deliberately left out. */
    private function note(array $record): ?string
    {
        $parts = [];

        foreach (['published_at_note', 'omitted', 'import_note'] as $field) {
            $value = $record[$field] ?? null;

            if (is_array($value)) {
                // What was left out is kept as the reason alone: the person it
                // came from is not named anywhere on the site.
                $value = implode(' | ', array_map(function ($item) {
                    if (is_array($item)) {
                        return (string) ($item['reason'] ?? $item['note'] ?? '');
                    }

                    return (string) $item;
                }, $value));
            }

            $value = trim((string) $value);

            if ($value !== '') {
                $parts[] = $value;
            }
        }

        return $parts === [] ? null : implode("\n", $parts);
    }

    private function licenceAllowsReuse(string $licence): bool
    {
        $licence = strtolower($licence);

        foreach (self::REUSE_LICENCES as $allowed) {
            if (str_starts_with($licence, $allowed)) {
                return true;
            }
        }

        return false;
    }

    /** @param array<string, mixed> $clean */
    private function questionKey(array $clean): string
    {
        return hash('sha256', SearchText::normalize($clean['source_url']).'|'.SearchText::normalize($clean['title']));
    }

    private function answerKey(string $questionKey, string $body): string
    {
        return hash('sha256', $questionKey.'|'.SearchText::normalize($body));
    }

    private function unchangedOrUpdated(Question $question, array $clean): void
    {
        $same = $question->body === $clean['body'] && $question->licence === $clean['licence'];

        $same ? $this->unchanged++ : $this->updated++;
    }

    /** @param array<int, string> $tags */
    private function attachTags(Question $question, array $tags): void
    {
        foreach ($tags as $name) {
            $tag = Tag::query()->firstOrCreate(
                ['slug' => Str::slug($name) ?: $name],
                ['name' => $name]
            );

            $question->tags()->syncWithoutDetaching([$tag->id]);
        }
    }

    private function importAccount(): User
    {
        $account = User::query()->firstOrCreate(
            ['username' => 'qa-import'],
            [
                'name' => 'مصادر عطور',
                'email' => 'qa-import@tarkeeba.local',
                'password' => Hash::make(Str::random(40)),
                'locale' => 'ar',
                'bio' => 'الحساب اللي بينشر أسئلة وأجوبة متجمّعة من مصادر عامة، وكل سطر فيه مصدره ورخصته.',
                'avatar_color' => 'ink',
            ]
        );

        $account->forceFill([
            'is_team' => true,
            'is_seeded' => true,
            'email_verified_at' => $account->email_verified_at ?? now(),
        ])->save();

        return $account;
    }

    private function report(bool $dry): void
    {
        $this->newLine();
        $this->line($dry ? 'Dry run, nothing written.' : 'Import finished.');
        $this->table(['', 'count'], [
            ['questions created', $this->created],
            ['questions updated', $this->updated],
            ['questions unchanged', $this->unchanged],
            ['questions rejected', $this->rejected],
            ['answers created', $this->answersCreated],
            ['answers updated', $this->answersUpdated],
        ]);

        foreach (array_slice($this->problems, 0, 10) as $problem) {
            $this->warn($problem);
        }

        if (count($this->problems) > 10) {
            $this->warn(sprintf('... and %d more problems', count($this->problems) - 10));
        }
    }
}
