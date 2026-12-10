<?php

namespace App\Import\Qa;

use App\Models\Question;
use Illuminate\Console\Command;

/**
 * The counters and the problem list of one import run, so the classes that do
 * the work do not each hold their own tally.
 */
class ImportReport
{
    public int $created = 0;

    /** Records held back because an earlier record in the same batch repeats them. */
    public int $repeatedInBatch = 0;

    public int $updated = 0;

    public int $unchanged = 0;

    public int $rejected = 0;

    public int $answersCreated = 0;

    public int $answersUpdated = 0;

    public int $safetyCreated = 0;

    /** Questions found by their post link rather than by their text. */
    public int $adoptedByUrl = 0;

    /** Imported answers removed because a newer file replaced their wording. */
    public int $answersReplaced = 0;

    public int $commentsCreated = 0;

    public int $commentsUpdated = 0;

    /** @var array<int, string> */
    public array $problems = [];

    public function problem(string $message): void
    {
        $this->problems[] = $message;
    }

    /** Every problem, not just the ten the console shows. */
    public function writeTo(?string $path): void
    {
        if ($path === null || $path === '') {
            return;
        }

        file_put_contents($path, json_encode($this->problems, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    }

    public function toConsole(Command $out, bool $dry, ?string $problemsPath = null): void
    {
        $this->writeTo($problemsPath);

        $out->newLine();
        $out->line($dry ? 'Dry run, nothing written.' : 'Import finished.');
        $out->table(['', 'count'], [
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

        $out->line($doubled->isEmpty()
            ? 'No post link is on the site twice.'
            : sprintf('%d post links are on the site twice: %s', $doubled->count(), $doubled->take(3)->implode(', ')));

        foreach (array_slice($this->problems, 0, 10) as $problem) {
            $out->warn($problem);
        }

        if (count($this->problems) > 10) {
            $out->warn(sprintf('... and %d more problems', count($this->problems) - 10));
        }
    }
}
