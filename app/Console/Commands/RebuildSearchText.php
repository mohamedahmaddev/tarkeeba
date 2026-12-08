<?php

namespace App\Console\Commands;

use App\Models\Oil;
use App\Models\Question;
use Illuminate\Console\Command;

/**
 * Rebuilds the searchable text of every catalogue row. The text is written
 * when a row is saved, so rows that were imported before the search rules
 * changed keep their old text until they are saved again.
 */
class RebuildSearchText extends Command
{
    protected $signature = 'search:rebuild';

    protected $description = 'Rebuild the searchable text of the oil catalogue';

    public function handle(): int
    {
        $count = 0;

        Oil::query()->orderBy('id')->chunk(200, function ($oils) use (&$count): void {
            foreach ($oils as $oil) {
                $oil->save();
                $count++;
            }
        });

        $questions = 0;

        Question::query()->orderBy('id')->chunk(200, function ($rows) use (&$questions): void {
            foreach ($rows as $row) {
                $row->save();
                $questions++;
            }
        });

        $this->info('Rebuilt search text for '.$count.' oils and '.$questions.' questions.');

        return self::SUCCESS;
    }
}
