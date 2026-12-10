<?php

namespace App\Import\Qa;

use App\Models\Answer;
use App\Models\Question;
use App\Models\User;

/**
 * The site's own safety answer on a question. It is written here and never
 * copied from a member, so it carries no source and the site's own licence.
 */
class SafetyAnswerWriter
{
    public function __construct(private readonly ImportReport $report) {}

    public function write(Question $question, string $questionKey, string $body, User $account): void
    {
        $safetyKey = $questionKey.'|safety';
        $row = Answer::query()->where('import_key', $safetyKey)->first();

        if ($row === null) {
            $question->answers()->create([
                'user_id' => $account->id,
                'body' => $body,
                'source_url' => null,
                'licence' => 'site-original',
                'wording' => 'paraphrase',
                'import_key' => $safetyKey,
                'is_safety' => true,
                'is_seeded' => true,
            ]);
            $this->report->safetyCreated++;

            return;
        }

        $row->fill([
            'body' => $body,
            'is_safety' => true,
        ])->save();
        $this->report->answersUpdated++;
    }
}
