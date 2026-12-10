<?php

namespace App\Import\Qa;

use App\Models\Answer;
use App\Models\Question;
use App\Models\Tag;
use App\Services\Slugger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * One run over a corpus: validate each record, find the question it belongs
 * to, then write it and its answers in a transaction. Everything the run
 * needs is composed in, so this class only decides the order of the steps.
 */
class QaImportRun
{
    public function __construct(
        private readonly ImportReport $report,
        private readonly RecordValidator $validator,
        private readonly DuplicateFinder $finder,
        private readonly CommentImporter $comments,
        private readonly SafetyAnswerWriter $safety,
        private readonly AuthorPicker $authors,
        private readonly Slugger $slugger,
    ) {}

    /** @param array<int, mixed> $records */
    public function run(array $records, bool $dry, string $batch, int $limit = 0): void
    {
        $seen = [];
        $account = $dry ? null : $this->authors->importAccount();

        foreach ($records as $index => $record) {
            if ($limit > 0 && $index >= $limit) {
                break;
            }

            $clean = $this->validator->validate($record, $index);

            if ($clean === null) {
                $this->report->rejected++;

                continue;
            }

            $repeat = $this->finder->repeatInBatch($clean['title'], $clean['body'], $seen);

            if ($repeat !== null) {
                $this->report->repeatedInBatch++;
                $this->report->problem(sprintf(
                    'record %d: repeats record %d in this batch («%s»), so it was held back',
                    $index,
                    $repeat,
                    $clean['title']
                ));

                continue;
            }

            $seen[$index] = ['title' => $clean['title'], 'body' => $clean['body']];

            $key = $this->finder->questionKey($clean);
            $existing = $this->finder->findExisting($clean);

            if ($existing === null) {
                $this->finder->noteNearby($index, $clean);
            }

            if ($dry) {
                $existing ? $this->unchangedOrUpdated($existing, $clean) : $this->report->created++;

                foreach ($clean['answers'] as $answer) {
                    $answerKey = $this->finder->answerKey($key, $answer['body']);
                    $found = $existing?->answers()->where('import_key', $answerKey)->exists();
                    $found ? $this->report->answersUpdated++ : $this->report->answersCreated++;
                    $this->report->commentsCreated += $this->comments->count($answer['comments']);
                }

                if ($clean['safety_answer'] !== null) {
                    $this->report->safetyCreated++;
                }

                $this->report->commentsCreated += $this->comments->count($clean['comments']);

                continue;
            }

            $replacing = $existing !== null
                && $existing->import_batch !== null
                && $existing->import_batch !== $batch
                && $existing->source_platform === 'facebook_group';

            DB::transaction(function () use ($clean, $key, $existing, $account, $batch, $replacing): void {
                if ($existing === null) {
                    $question = Question::query()->create([
                        'user_id' => $this->authors->authorFor($key) ?? $account->id,
                        'title' => $clean['title'],
                        'slug' => $this->slugger->unique($clean['title'], Question::class),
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
                    $this->report->created++;
                } else {
                    $question = $existing;
                    $this->unchangedOrUpdated($question, $clean);
                    $question->fill([
                        'user_id' => $this->authors->authorFor($key) ?? $question->user_id,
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
                $this->comments->attach($question, $clean['comments'], $account);

                // A newer file for the same post replaces what the older file
                // wrote: its imported answers go, so the thread is the new
                // wording and not two versions of it. The site's own safety
                // answer stays.
                if ($replacing) {
                    foreach ($question->answers()->where('is_seeded', true)->whereNotNull('import_key')->where('is_safety', false)->get() as $stale) {
                        $stale->comments()->delete();
                        $stale->delete();
                        $this->report->answersReplaced++;
                    }
                }

                if ($clean['safety_answer'] !== null) {
                    $this->safety->write($question, $key, $clean['safety_answer'], $account);
                }

                $existingAnswers = $question->answers()->orderBy('id')->get()->values();

                foreach ($clean['answers'] as $index => $answer) {
                    $answerKey = $this->finder->answerKey($key, $answer['body']);
                    $row = Answer::query()->where('import_key', $answerKey)->first();

                    // The key carries the answer text, so rewording it would look
                    // like a brand new answer. Fall back to the answer this record
                    // already wrote in the same position and correct it in place.
                    if ($row === null && ($same = $existingAnswers->get($index)) !== null) {
                        $row = $same;
                    }

                    if ($row === null) {
                        $row = $question->answers()->create([
                            'user_id' => $this->authors->authorFor($answerKey) ?? $account->id,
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
                        $this->report->answersCreated++;
                    } else {
                        $row->fill([
                            'user_id' => $this->authors->authorFor($answerKey) ?? $row->user_id,
                            'import_key' => $answerKey,
                            'body' => $answer['body'],
                            'author_name' => $answer['author_name'],
                            'author_role' => $answer['author_role'],
                            'author_is_alias' => $answer['author_is_alias'],
                            'source_url' => $answer['source_url'] ?? $clean['source_url'],
                            'licence' => $answer['licence'] ?? $clean['licence'],
                            'wording' => $answer['wording'],
                        ])->save();
                        $this->report->answersUpdated++;
                    }

                    $this->comments->attach($row, $answer['comments'], $account);
                }

                $question->forceFill([
                    'answers_count' => $question->answers()->count(),
                    'last_activity_at' => $question->answers()->max('created_at') ?? now(),
                ])->save();
            });
        }
    }

    private function unchangedOrUpdated(Question $question, array $clean): void
    {
        $same = $question->body === $clean['body'] && $question->licence === $clean['licence'];

        $same ? $this->report->unchanged++ : $this->report->updated++;
    }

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
}
