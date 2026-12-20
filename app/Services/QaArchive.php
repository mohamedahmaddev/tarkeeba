<?php

namespace App\Services;

use App\Models\Answer;
use App\Models\Question;
use Illuminate\Support\Facades\DB;

/**
 * A copy of the questions and answers the site holds, in the shapes that are
 * useful away from the site: JSON to keep and read back, CSV to open in a
 * spreadsheet. The database copy lives here too, because both are written by
 * the same daily run.
 */
class QaArchive
{
    /** Where the saved database copies go, under storage/. */
    public const BACKUP_DIR = 'app/backups';

    /** Where the saved JSON exports go, under storage/. */
    public const EXPORT_DIR = 'app/exports';

    public function counts(): array
    {
        return [
            'questions' => Question::query()->count(),
            'answers' => Answer::query()->count(),
        ];
    }

    /** Everything the site holds as questions and answers, ready to be written. */
    public function payload(): array
    {
        $questions = Question::query()
            ->with(['user', 'tags', 'answers.user'])
            ->orderBy('id')
            ->get();

        $answers = $questions->sum(fn (Question $question) => $question->answers->count());

        return [
            'site' => rtrim((string) config('app.url'), '/'),
            'exported_at' => now()->toIso8601String(),
            'counts' => ['questions' => $questions->count(), 'answers' => $answers],
            'questions' => $questions->map(fn (Question $question) => $this->question($question))->all(),
        ];
    }

    /** Writes the JSON export and returns the file it wrote. */
    public function writeExport(): array
    {
        $payload = $this->payload();
        $path = $this->directory(self::EXPORT_DIR).'/qa-'.now()->format('Y-m-d-His').'.json';

        file_put_contents($path, json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));

        return ['path' => $path, 'counts' => $payload['counts']];
    }

    /** Copies the SQLite database without stopping the site. */
    public function backupDatabase(): array
    {
        $path = $this->directory(self::BACKUP_DIR).'/database-'.now()->format('Y-m-d-His').'.sqlite';
        $source = (string) config('database.connections.sqlite.database');

        try {
            // VACUUM INTO writes a consistent copy of a database in use. On a
            // server too old for it, a plain copy is better than no copy.
            DB::statement("VACUUM INTO '".str_replace("'", "''", $path)."'");
        } catch (\Throwable $error) {
            copy($source, $path);
        }

        return ['path' => $path, 'bytes' => (int) filesize($path)];
    }

    public function csvQuestions(): string
    {
        $rows = [[
            'id', 'slug', 'title', 'body', 'tags', 'author', 'source_label', 'source_url',
            'licence', 'wording', 'import_batch', 'views', 'votes', 'answers', 'created_at', 'path',
        ]];

        Question::query()->with(['user', 'tags'])->withCount('answers')->orderBy('id')->chunk(200, function ($questions) use (&$rows) {
            foreach ($questions as $question) {
                $rows[] = [
                    $question->id,
                    $question->slug,
                    $question->title,
                    $question->body,
                    $question->tags->pluck('name')->implode(', '),
                    $question->user?->name,
                    $question->source_label,
                    $question->source_url,
                    $question->licence,
                    $question->wording,
                    $question->import_batch,
                    $question->views,
                    $question->votes_count,
                    $question->answers_count,
                    $question->created_at?->format('Y-m-d H:i'),
                    '/questions/'.$question->slug,
                ];
            }
        });

        return $this->csv($rows);
    }

    public function csvAnswers(): string
    {
        $rows = [[
            'id', 'question_id', 'question_title', 'body', 'author', 'author_role',
            'is_accepted', 'is_safety', 'votes', 'source_url', 'licence', 'wording', 'created_at',
        ]];

        Answer::query()->with('question')->orderBy('id')->chunk(200, function ($answers) use (&$rows) {
            foreach ($answers as $answer) {
                $rows[] = [
                    $answer->id,
                    $answer->question_id,
                    $answer->question?->title,
                    $answer->body,
                    $answer->user?->name ?? $answer->author_name,
                    $answer->author_role,
                    $answer->is_accepted ? 'yes' : 'no',
                    $answer->is_safety ? 'yes' : 'no',
                    $answer->votes_count,
                    $answer->source_url,
                    $answer->licence,
                    $answer->wording,
                    $answer->created_at?->format('Y-m-d H:i'),
                ];
            }
        });

        return $this->csv($rows);
    }

    /** The saved copies, newest first, so the panel can list them. */
    public function files(): array
    {
        $files = [];

        foreach ([self::BACKUP_DIR => 'database', self::EXPORT_DIR => 'export'] as $relative => $kind) {
            foreach (glob(storage_path($relative).'/*') ?: [] as $path) {
                if (! is_file($path)) {
                    continue;
                }

                $files[] = [
                    'kind' => $kind,
                    'name' => basename($path),
                    'bytes' => (int) filesize($path),
                    'at' => (int) filemtime($path),
                ];
            }
        }

        usort($files, fn (array $a, array $b) => $b['at'] <=> $a['at']);

        return $files;
    }

    /** The path of a saved copy, or null when no copy goes by that name. */
    public function path(string $name): ?string
    {
        $name = basename($name);

        foreach ([self::BACKUP_DIR, self::EXPORT_DIR] as $relative) {
            $candidate = storage_path($relative.'/'.$name);

            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    /** Keeps the newest $keep copies in a directory and removes the rest. */
    public function prune(string $relative, int $keep): array
    {
        $paths = glob(storage_path($relative).'/*') ?: [];
        usort($paths, fn (string $a, string $b) => filemtime($b) <=> filemtime($a));

        $removed = [];

        foreach (array_slice($paths, max(1, $keep)) as $path) {
            if (is_file($path) && unlink($path)) {
                $removed[] = basename($path);
            }
        }

        return $removed;
    }

    private function directory(string $relative): string
    {
        $path = storage_path($relative);

        if (! is_dir($path)) {
            mkdir($path, 0775, true);
        }

        return $path;
    }

    private function csv(array $rows): string
    {
        $handle = fopen('php://temp', 'r+');

        foreach ($rows as $row) {
            fputcsv($handle, $row, ',', '"', '');
        }

        rewind($handle);
        $csv = (string) stream_get_contents($handle);
        fclose($handle);

        // The byte order mark is what makes Excel open Arabic as Arabic.
        return "\xEF\xBB\xBF".$csv;
    }

    /** A date as ISO 8601, whichever way the model hands it over. */
    private function iso(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return $value instanceof \Illuminate\Support\Carbon
            ? $value->toIso8601String()
            : \Illuminate\Support\Carbon::parse($value)->toIso8601String();
    }

    private function question(Question $question): array
    {
        return [
            'id' => $question->id,
            'slug' => $question->slug,
            'path' => '/questions/'.$question->slug,
            'title' => $question->title,
            'body' => $question->body,
            'status' => $question->status,
            'tags' => $question->tags->pluck('name')->all(),
            'details' => $question->details,
            'asked_by' => $question->asked_by,
            'author' => $question->user?->name,
            'author_username' => $question->user?->username,
            'source_url' => $question->source_url,
            'source_label' => $question->source_label,
            'source_platform' => $question->source_platform,
            'licence' => $question->licence,
            'wording' => $question->wording,
            'import_batch' => $question->import_batch,
            'views' => $question->views,
            'votes' => $question->votes_count,
            'answers_count' => $question->answers->count(),
            'accepted_answer_id' => $question->accepted_answer_id,
            'created_at' => $this->iso($question->created_at),
            'published_at' => $this->iso($question->published_at),
            'answers' => $question->answers->map(fn (Answer $answer) => [
                'id' => $answer->id,
                'body' => $answer->body,
                'author' => $answer->user?->name,
                'author_username' => $answer->user?->username,
                'author_name' => $answer->author_name,
                'author_role' => $answer->author_role,
                'is_accepted' => (bool) $answer->is_accepted,
                'is_safety' => (bool) $answer->is_safety,
                'votes' => $answer->votes_count,
                'source_url' => $answer->source_url,
                'licence' => $answer->licence,
                'wording' => $answer->wording,
                'created_at' => $this->iso($answer->created_at),
            ])->all(),
        ];
    }
}
