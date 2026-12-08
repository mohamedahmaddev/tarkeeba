<?php

namespace App\Console\Commands;

use App\Models\BatchComponent;
use App\Models\Oil;
use App\Support\SearchText;
use Illuminate\Console\Command;

/**
 * A batch component is often a free-text name. When that name is exactly an
 * oil we already have (after folding hamza, ya, ta marbuta and a leading
 * «زيت»), point the component at the oil so the oil page can show the mixes
 * that really use it. Nothing is guessed: only identical names are linked.
 */
class LinkComponentsToOils extends Command
{
    protected $signature = 'oils:link-components';

    protected $description = 'Link free-text batch components to catalogue oils by exact folded name';

    public function handle(): int
    {
        $index = [];

        foreach (Oil::query()->get(['id', 'name', 'name_en']) as $oil) {
            $index[SearchText::normalize($oil->name)] ??= $oil->id;

            if ($oil->name_en) {
                $index[SearchText::normalize($oil->name_en)] ??= $oil->id;
            }
        }

        $linked = 0;

        BatchComponent::query()->whereNull('oil_id')->whereNotNull('name')->chunkById(200, function ($components) use ($index, &$linked) {
            foreach ($components as $component) {
                $plain = SearchText::normalize($component->name);

                if ($plain === '') {
                    continue;
                }

                $candidates = [$plain];

                if (str_starts_with($plain, 'زيت ')) {
                    $candidates[] = trim(mb_substr($plain, 4));
                }

                foreach ($candidates as $candidate) {
                    if (isset($index[$candidate])) {
                        $component->forceFill(['oil_id' => $index[$candidate]])->save();
                        $linked++;
                        break;
                    }
                }
            }
        });

        $this->info('linked '.$linked.' components to oils');

        return self::SUCCESS;
    }
}
