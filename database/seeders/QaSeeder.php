<?php

namespace Database\Seeders;

use App\Models\Question;
use Illuminate\Database\Seeder;

/**
 * The sample threads that used to live here are gone: nothing on the site is
 * written by an account that is not real. This seeder keeps the badge
 * definitions in place and removes any sample thread an older deploy left.
 */
class QaSeeder extends Seeder
{
    public function run(): void
    {
        app(\App\Services\BadgeService::class)->ensureDefinitions();

        $sampleSlugs = [
            'ezay-athbt-nsba-alanbr-fy-khlta-msk-mn-ghyr-ma-ytgha',
            'alkhwl-96-wla-99-lltatyq-altwyl',
            'same-formula-two-suppliers-how-do-you-record-the-difference',
            'zyt-alawd-alhndy-bysmr-lwn-alsael-bad-shhryn-dh-tbyay',
        ];

        Question::query()
            ->whereIn('slug', $sampleSlugs)
            ->get()
            ->each(function (Question $question): void {
                $question->delete();
            });

        app(\App\Services\TagService::class)->refreshCounts();
    }
}
