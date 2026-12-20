<?php

namespace App\Console\Commands;

use App\Services\QaArchive;
use Illuminate\Console\Command;

/**
 * Writes the two copies the site keeps of itself: the database file and a JSON
 * export of every question and answer. The panel's scheduled task runs this
 * once a day; the panel can run it on demand too.
 */
class BackupSite extends Command
{
    protected $signature = 'site:backup {--keep=14 : How many copies of each kind to keep}';

    protected $description = 'Copy the database and export the questions and answers to storage/app';

    public function handle(QaArchive $archive): int
    {
        $keep = max(1, (int) $this->option('keep'));

        $backup = $archive->backupDatabase();
        $this->line('db: '.$backup['path'].' ('.$this->size($backup['bytes']).')');

        $export = $archive->writeExport();
        $this->line('export: '.$export['path'].' ('.$export['counts']['questions'].' questions, '.$export['counts']['answers'].' answers)');

        foreach ([QaArchive::BACKUP_DIR, QaArchive::EXPORT_DIR] as $directory) {
            $removed = $archive->prune($directory, $keep);

            if ($removed !== []) {
                $this->line('pruned '.count($removed).' old copy of '.$directory);
            }
        }

        return self::SUCCESS;
    }

    private function size(int $bytes): string
    {
        return $bytes >= 1048576 ? round($bytes / 1048576, 1).' MB' : round($bytes / 1024).' KB';
    }
}
