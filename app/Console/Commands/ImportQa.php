<?php

namespace App\Console\Commands;

use App\Models\AlcoholBrand;
use App\Models\AlcoholType;
use App\Models\Answer;
use App\Models\Comment;
use App\Models\Question;
use App\Models\Tag;
use App\Models\User;
use App\Services\QuestionDuplicates;
use App\Services\Slugger;
use App\Support\SearchText;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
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
    protected $signature = 'qa:import {file : JSON file of records} {--dry-run} {--batch=import} {--limit=0} {--keep-names} {--allow-short} {--problems=}';

    protected $description = 'Import questions and answers from a JSON corpus, idempotently';

    /** Licences that allow the text to be shown as it was written. */
    private const REUSE_LICENCES = ['cc-by', 'cc-by-sa', 'cc0', 'public-domain', 'pd'];

    private int $created = 0;

    /** Records held back because an earlier record in the same batch repeats them. */
    private int $repeatedInBatch = 0;

    private int $updated = 0;

    private int $unchanged = 0;

    private int $rejected = 0;

    private int $answersCreated = 0;

    private int $answersUpdated = 0;

    private int $safetyCreated = 0;

    /** Questions found by their post link rather than by their text. */
    private int $adoptedByUrl = 0;

    /** Imported answers removed because a newer file replaced their wording. */
    private int $answersReplaced = 0;

    private int $commentsCreated = 0;

    private int $commentsUpdated = 0;

    /** @var array<int, string> */
    private array $problems = [];

    /** A file of group answers keeps its one-line answers; a corpus does not. */
    private bool $allowShort = false;

    /** @var array<int, int>|null the site's own community accounts, in id order */
    private ?array $communityIds = null;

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

        $this->allowShort = (bool) $this->option('allow-short') || (bool) ($decoded['allow_short_answers'] ?? false);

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
        $seen = [];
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

            $repeat = $this->repeatInBatch($clean['title'], $clean['body'], $seen);

            if ($repeat !== null) {
                $this->repeatedInBatch++;
                $this->problems[] = sprintf(
                    'record %d: repeats record %d in this batch («%s»), so it was held back',
                    $index,
                    $repeat,
                    $clean['title']
                );

                continue;
            }

            $seen[$index] = ['title' => $clean['title'], 'body' => $clean['body']];

            $key = $this->questionKey($clean);
            $existing = Question::query()->where('import_key', $key)->first();

            if ($existing === null) {
                // One post, one question. A record from a post that is already
                // on the site updates that question in place, even when the
                // wording changed completely, so a second copy never appears.
                $existing = Question::query()
                    ->where('source_url', $clean['source_url'])
                    ->orderBy('id')
                    ->first();

                if ($existing !== null) {
                    $this->adoptedByUrl++;
                }
            }

            $existing = $existing ?? $this->matchReworded($clean);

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
                    $this->commentsCreated += $this->countComments($answer['comments']);
                }

                if ($clean['safety_answer'] !== null) {
                    $this->safetyCreated++;
                }

                $this->commentsCreated += $this->countComments($clean['comments']);

                continue;
            }

            $replacing = $existing !== null
                && $existing->import_batch !== null
                && $existing->import_batch !== $batch
                && $existing->source_platform === 'facebook_group';

            DB::transaction(function () use ($clean, $key, $existing, $account, $batch, $slugger, $replacing): void {
                if ($existing === null) {
                    $question = Question::query()->create([
                        'user_id' => $this->authorFor($key) ?? $account->id,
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
                        'alcohol_brand_id' => $clean['alcohol_brand_id'],
                        'alcohol_type_id' => $clean['alcohol_type_id'],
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
                        'user_id' => $this->authorFor($key) ?? $question->user_id,
                        'import_key' => $key,
                        'title' => $clean['title'],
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
                        'alcohol_brand_id' => $clean['alcohol_brand_id'],
                        'alcohol_type_id' => $clean['alcohol_type_id'],
                    ])->save();
                }

                $this->attachTags($question, $clean['tags']);
                $this->attachComments($question, $clean['comments'], $account);

                // A newer file for the same post replaces what the older file
                // wrote: its imported answers go, so the thread is the new
                // wording and not two versions of it. The site's own safety
                // answer stays.
                if ($replacing) {
                    foreach ($question->answers()->where('is_seeded', true)->whereNotNull('import_key')->where('is_safety', false)->get() as $stale) {
                        $stale->comments()->delete();
                        $stale->delete();
                        $this->answersReplaced++;
                    }
                }

                if ($clean['safety_answer'] !== null) {
                    $safetyKey = $key.'|safety';
                    $safetyRow = Answer::query()->where('import_key', $safetyKey)->first();

                    if ($safetyRow === null) {
                        $question->answers()->create([
                            'user_id' => $account->id,
                            'body' => $clean['safety_answer'],
                            'source_url' => null,
                            'licence' => 'site-original',
                            'wording' => 'paraphrase',
                            'import_key' => $safetyKey,
                            'is_safety' => true,
                            'is_seeded' => true,
                        ]);
                        $this->safetyCreated++;
                    } else {
                        $safetyRow->fill([
                            'body' => $clean['safety_answer'],
                            'is_safety' => true,
                        ])->save();
                        $this->answersUpdated++;
                    }
                }

                $existingAnswers = $question->answers()->orderBy('id')->get()->values();

                foreach ($clean['answers'] as $index => $answer) {
                    $answerKey = $this->answerKey($key, $answer['body']);
                    $row = Answer::query()->where('import_key', $answerKey)->first();

                    // The key carries the answer text, so rewording it would look
                    // like a brand new answer. Fall back to the answer this record
                    // already wrote in the same position and correct it in place.
                    if ($row === null && ($same = $existingAnswers->get($index)) !== null) {
                        $row = $same;
                    }

                    if ($row === null) {
                        $row = $question->answers()->create([
                            'user_id' => $this->authorFor($answerKey) ?? $account->id,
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
                            'user_id' => $this->authorFor($answerKey) ?? $row->user_id,
                            'import_key' => $answerKey,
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

                    $this->attachComments($row, $answer['comments'], $account);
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
    /**
     * An imported answer is written by one of the site's own community accounts,
     * picked by the answer itself so the same member keeps the same voice on a
     * re-run and a thread reads as several people rather than one account.
     */
    private function authorFor(string $key): ?int
    {
        if ($this->communityIds === null) {
            $this->communityIds = User::query()
                ->where('is_community_account', true)
                ->orderBy('id')
                ->pluck('id')
                ->all();
        }

        if ($this->communityIds === []) {
            return null;
        }

        return $this->communityIds[crc32($key) % count($this->communityIds)];
    }

    private function validate(mixed $record, int $index): ?array
    {
        if (! is_array($record)) {
            $this->problems[] = "record $index: not an object";

            return null;
        }

        // The site is Arabic. A record harvested from an English source
        // carries its Arabic rendering beside the original; that rendering is
        // what gets published, and a record with none is refused rather than
        // putting English on an Arabic page.
        $title = trim((string) ($record['title_ar'] ?? '')) ?: trim((string) ($record['title'] ?? ''));
        $body = trim((string) ($record['body_ar'] ?? '')) ?: trim((string) ($record['body'] ?? ''));
        $url = trim((string) ($record['source_url'] ?? ''));
        $licence = trim((string) ($record['licence'] ?? ''));

        if (! $this->isArabic($title) || ! $this->isArabic($body)) {
            $this->problems[] = "record $index: no Arabic text to publish (source language is not Arabic and no Arabic rendering was given)";

            return null;
        }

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

        // «quoted» is a group member's own words, published as written and
        // attributed to the group post it came from. It is quotation with the
        // link beside it, not a licence to reuse the text, so it does not need
        // a reuse licence; it does need the group post it came from.
        $wording = strtolower(trim((string) ($record['wording'] ?? 'paraphrase')));
        $wording = in_array($wording, ['verbatim', 'quoted'], true) ? $wording : 'paraphrase';

        $platform = trim((string) ($record['source_platform'] ?? ''));

        if ($wording === 'quoted' && $platform !== 'facebook_group') {
            $this->problems[] = "record $index: quoted wording is only for a group post, and this record names no group";

            return null;
        }

        if ($wording === 'verbatim' && ! $this->licenceAllowsReuse($licence)) {
            $this->problems[] = "record $index: verbatim text under licence «{$licence}», which does not allow reuse";

            return null;
        }

        // No prices, no phone numbers, no supplier advertising, whatever the
        // wording: with the group's own text going up as written, the check
        // has to happen here instead of in a rewrite.
        if (($reason = $this->unsafeOrCommercial($body)) !== null) {
            $this->problems[] = "record $index: the question body carries {$reason}, so the record was refused";

            return null;
        }

        $askedBy = trim((string) ($record['asked_by'] ?? ''));
        $answers = [];

        foreach ((array) ($record['answers'] ?? []) as $position => $answer) {
            $answerBody = trim((string) ($answer['body_ar'] ?? '')) ?: trim((string) ($answer['body'] ?? ''));

            if ($answerBody !== '' && ! $this->isArabic($answerBody) && ! $this->isNumericOnly($answerBody)) {
                $this->problems[] = "record $index answer $position: no Arabic text to publish, so the answer was skipped";

                continue;
            }

            // A four-character reply is dropped and logged; the question still
            // lands with the answers that carry something. Losing a whole
            // thread over one thin answer is the worse trade.
            // A group answer is often one line, sometimes one word: «يورو فارم».
            // Padding it would be inventing, so --allow-short keeps what was
            // actually said; the default still drops a thin answer.
            $minimum = $this->allowShort ? 2 : 10;

            if (mb_strlen($answerBody) < $minimum) {
                $this->problems[] = sprintf(
                    'record %d answer %d: body is %d characters, under %d, so the answer was skipped',
                    $index,
                    $position,
                    mb_strlen($answerBody),
                    $minimum
                );

                continue;
            }

            if (($reason = $this->unsafeOrCommercial($answerBody)) !== null) {
                $this->problems[] = "record $index answer $position: the answer carries {$reason}, so it was skipped";

                continue;
            }

            $answerWording = strtolower(trim((string) ($answer['wording'] ?? $wording)));
            $answerWording = in_array($answerWording, ['verbatim', 'quoted'], true) ? $answerWording : 'paraphrase';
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
                'comments' => $this->cleanComments($answer['comments'] ?? [], $index, 'answer '.$position),
                'body' => $answerBody,
                'author_name' => $author !== '' ? $author : null,
                'author_is_alias' => (bool) ($answer['author_is_alias'] ?? false),
                'author_role' => trim((string) ($answer['author_role'] ?? '')) ?: null,
                'source_url' => trim((string) ($answer['source_url'] ?? '')) ?: null,
                'licence' => $answerLicence,
                'wording' => $answerWording,
            ];
        }

        // A safety answer is the site's own text, so it is written here and
        // never copied from a member: the record carries it as plain Arabic
        // under «safety_answer». It is the only reason a record may arrive with
        // no imported answers at all, which is what happens when the replies in
        // the thread give advice that must not be published.
        $safety = $record['safety_answer'] ?? null;
        $safetyBody = is_array($safety)
            ? trim((string) ($safety['body_ar'] ?? $safety['body'] ?? ''))
            : trim((string) $safety);

        if ($safetyBody !== '' && ! $this->isArabic($safetyBody)) {
            $this->problems[] = "record $index: the safety answer must be written in Arabic";

            return null;
        }

        if ($safetyBody !== '' && mb_strlen($safetyBody) < 60) {
            $this->problems[] = "record $index: the safety answer is too short to say anything useful";

            return null;
        }

        if ($answers === [] && $safetyBody === '') {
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
            'safety_answer' => $safetyBody !== '' ? $safetyBody : null,
            'comments' => $this->cleanComments($record['comments'] ?? [], $index, 'record'),
            'alcohol_brand_id' => $this->alcoholId(AlcoholBrand::class, $record['alcohol_brand'] ?? null, $index, 'alcohol_brand'),
            'alcohol_type_id' => $this->alcoholId(AlcoholType::class, $record['alcohol_type'] ?? null, $index, 'alcohol_type'),
        ];
    }

    /** @param  array<int, array{body:string, replies:array<int, array{body:string}>}>  $comments */
    private function countComments(array $comments): int
    {
        $total = 0;

        foreach ($comments as $comment) {
            $total += 1 + $this->countComments($comment['replies'] ?? []);
        }

        return $total;
    }

    /** @return array<int, array{body:string, replies:array<int, array{body:string}>}> */
    private function cleanComments(mixed $rows, int $index, string $where): array
    {
        $clean = [];

        foreach ((array) $rows as $position => $row) {
            $body = trim((string) (is_array($row) ? ($row['body'] ?? '') : ''));

            if ($body === '') {
                continue;
            }

            if (! $this->isArabic($body)) {
                $this->problems[] = "record $index {$where} comment {$position}: not Arabic, so it was skipped";

                continue;
            }

            $clean[] = [
                'body' => $body,
                'replies' => array_values(array_filter(array_map(
                    fn ($reply) => ['body' => trim((string) (is_array($reply) ? ($reply['body'] ?? '') : ''))],
                    (array) (is_array($row) ? ($row['replies'] ?? []) : [])
                ), fn ($reply) => $reply['body'] !== '')),
            ];
        }

        return $clean;
    }

    /** The alcohol entry a question is about, when the record names one. */
    private function alcoholId(string $model, mixed $slug, int $index, string $field): ?int
    {
        $slug = trim((string) $slug);

        if ($slug === '') {
            return null;
        }

        $id = $model::query()->where('slug', $slug)->value('id');

        if ($id === null) {
            $this->problems[] = "record {$index}: {$field} «{$slug}» is not on the site, so the question was not tied to it";
        }

        return $id === null ? null : (int) $id;
    }

    /**
     * The follow-ups from the same thread, posted by the account that carries
     * the record. One level deep: a reply to a reply joins the same thread.
     *
     * @param  array<int, array{body:string, replies:array<int, array{body:string}>}>  $comments
     */
    private function attachComments(Model $commentable, array $comments, ?User $account, ?Comment $parent = null): void
    {
        if ($account === null || $comments === []) {
            return;
        }

        $existing = $commentable->comments()->get();

        foreach ($comments as $comment) {
            $hash = hash('sha256', SearchText::normalize($comment['body']));
            $row = $existing->first(fn (Comment $candidate) => hash('sha256', SearchText::normalize($candidate->body)) === $hash);

            if ($row === null) {
                $row = $commentable->comments()->create([
                    'user_id' => $this->authorFor($comment['body']) ?? $account->id,
                    'body' => $comment['body'],
                    'parent_id' => $parent?->id,
                    'is_seeded' => true,
                ]);
                $this->commentsCreated++;
            } else {
                $row->fill(['body' => $comment['body'], 'parent_id' => $parent?->id])->save();
                $this->commentsUpdated++;
            }

            $this->attachComments($commentable, $comment['replies'] ?? [], $account, $row);
        }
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

    /** Whether a string carries Arabic letters, so nothing else reaches the page. */
    /** A group answer is sometimes just the number: «25%». */
    private function isNumericOnly(string $text): bool
    {
        return preg_match('/^[\p{N}\s%.,،٫٪]+$/u', $text) === 1;
    }

    private function isArabic(string $text): bool
    {
        return preg_match('/\p{Arabic}/u', $text) === 1;
    }

    /** Every problem, not just the ten the console shows. */
    private function writeProblems(): void
    {
        $path = (string) $this->option('problems');

        if ($path === '') {
            return;
        }

        file_put_contents($path, json_encode($this->problems, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    }

    /**
     * The first record of a repeated pair is kept and the rest are held back
     * before anything is written: threads from one forum repeat each other, and
     * the site should not carry the same question five times in different words.
     *
     * @param  array<int, string>  $seen  titles already accepted in this run
     */
    /**
     * Two posts asking the same thing would publish the same thread twice. A
     * shared greeting is not a duplicate, so the body has to match as well.
     */
    private function repeatInBatch(string $title, string $body, array $seen): ?int
    {
        $terms = array_values(array_filter(
            SearchText::terms($title),
            fn (string $term) => mb_strlen($term) >= 3
        ));

        $bodyTerms = array_values(array_filter(
            SearchText::terms($body),
            fn (string $term) => mb_strlen($term) >= 3
        ));

        if ($terms === []) {
            return null;
        }

        $required = max(2, (int) ceil(count($terms) / 2));

        foreach ($seen as $index => $other) {
            $haystack = SearchText::normalize($other['title']);
            $hits = 0;

            foreach ($terms as $term) {
                if (SearchText::score($term, $haystack) > 0) {
                    $hits++;
                }
            }

            if ($hits < $required || (int) round(100 * $hits / count($terms)) < 60) {
                continue;
            }

            if ($bodyTerms === []) {
                return $index;
            }

            $bodyHaystack = SearchText::normalize($other['body']);
            $bodyHits = 0;

            foreach ($bodyTerms as $term) {
                if (SearchText::score($term, $bodyHaystack) > 0) {
                    $bodyHits++;
                }
            }

            if ((int) round(100 * $bodyHits / count($bodyTerms)) >= 50) {
                return $index;
            }
        }

        return null;
    }

    /**
     * A phone number, a price or a supplier's contact line must never go up,
     * and with the group's own wording being published as written this is the
     * only place left to catch it.
     */
    private function unsafeOrCommercial(string $text): ?string
    {
        if (preg_match('/(?:\+?20|0)\s?1[0125](?:\s?\d){8}/u', $text) === 1) {
            return 'a phone number';
        }

        if (preg_match('/\d[\d.,]*\s*(?:جنيه|ج\.?\s?م|جنية|EGP)/iu', $text) === 1
            || preg_match('/(?:جنيه|ج\.?\s?م)\s*\d/iu', $text) === 1) {
            return 'a price';
        }

        if (preg_match('/(?:واتس\s?اب|واتساب|تواصل|كلمني|كلموني|رقم تليفون|رقم الموبايل|مس(?:ؤ|ئ)ول مبيعات|مندوب)/u', $text) === 1) {
            return 'a supplier contact line';
        }

        return null;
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
    /**
     * The key carries the title, so correcting the wording of a title would read
     * as a brand new question. When the key misses, a record from the same
     * source with nearly the same title is that same question, and the import
     * takes it over under the new key.
     */
    private function matchReworded(array $clean): ?Question
    {
        $target = SearchText::normalize($clean['title']);
        $best = null;
        $bestScore = 0.0;

        $candidates = Question::query()
            ->where('source_url', $clean['source_url'])
            ->get(['id', 'title', 'import_key']);

        foreach ($candidates as $candidate) {
            similar_text($target, SearchText::normalize($candidate->title), $percent);

            if ($percent > $bestScore) {
                $best = $candidate;
                $bestScore = $percent;
            }
        }

        return $bestScore >= 85.0 ? Question::query()->find($best->id) : null;
    }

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
        $this->writeProblems();

        $this->newLine();
        $this->line($dry ? 'Dry run, nothing written.' : 'Import finished.');
        $this->table(['', 'count'], [
            ['questions created', $this->created],
            ['questions updated', $this->updated],
            ['questions unchanged', $this->unchanged],
            ['questions rejected', $this->rejected],
            ['repeats held back', $this->repeatedInBatch],
            ['answers created', $this->answersCreated],
            ['answers updated', $this->answersUpdated],
            ['matched by post link', $this->adoptedByUrl],
            ['old answers replaced', $this->answersReplaced],
            ['safety answers', $this->safetyCreated],
            ['comments created', $this->commentsCreated],
            ['comments updated', $this->commentsUpdated],
        ]);

        $doubled = Question::query()
            ->select('source_url')
            ->whereNotNull('source_url')
            ->groupBy('source_url')
            ->havingRaw('count(*) > 1')
            ->pluck('source_url');

        $this->line($doubled->isEmpty()
            ? 'No post link is on the site twice.'
            : sprintf('%d post links are on the site twice: %s', $doubled->count(), $doubled->take(3)->implode(', ')));

        foreach (array_slice($this->problems, 0, 10) as $problem) {
            $this->warn($problem);
        }

        if (count($this->problems) > 10) {
            $this->warn(sprintf('... and %d more problems', count($this->problems) - 10));
        }
    }
}
