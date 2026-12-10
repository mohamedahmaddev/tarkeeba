<?php

namespace App\Console\Commands;

use App\Import\Qa\AuthorPicker;
use App\Import\Qa\CommentImporter;
use App\Import\Qa\DuplicateFinder;
use App\Import\Qa\ImportReport;
use App\Import\Qa\QaImportRun;
use App\Import\Qa\RecordValidator;
use App\Import\Qa\SafetyAnswerWriter;
use App\Services\QuestionDuplicates;
use App\Services\Slugger;
use App\Support\PhonePriceGuard;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Imports a corpus of questions and answers. The work itself lives in
 * App\Import\Qa: this class reads the options and composes the run.
 */
class ImportQa extends Command
{
    protected $signature = 'qa:import {file : JSON file of records} {--dry-run} {--batch=import} {--limit=0} {--keep-names} {--allow-short} {--problems=}';

    protected $description = 'Import questions and answers from a JSON corpus, idempotently';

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

        // A file of group answers keeps its one-line answers; a corpus does not.
        $allowShort = (bool) $this->option('allow-short') || (bool) ($decoded['allow_short_answers'] ?? false);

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
        $report = new ImportReport();
        $authors = new AuthorPicker();
        $comments = new CommentImporter($report, $authors);

        $run = new QaImportRun(
            $report,
            new RecordValidator($report, $comments, app(PhonePriceGuard::class), $allowShort, (bool) $this->option('keep-names')),
            new DuplicateFinder($report, app(QuestionDuplicates::class)),
            $comments,
            new SafetyAnswerWriter($report),
            $authors,
            app(Slugger::class),
        );

        $run->run($records, $dry, Str::limit((string) $this->option('batch'), 60, ''), (int) $this->option('limit'));

        $report->toConsole($this, $dry, (string) $this->option('problems'));

        return self::SUCCESS;
    }
}
