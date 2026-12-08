<?php

namespace App\Support;

use App\Models\Oil;

/**
 * Which houses make a given clone, and which of them members rate closest to
 * the original. The ranking only exists when members have actually rated the
 * offers: with too few ratings the houses are listed unranked instead of being
 * given a score the site cannot back up.
 */
class CloneHouses
{
    public const MIN_RATINGS_TO_RANK = 3;

    public const MIN_RATINGS_FOR_BEST = 2;

    public static function for(Oil $oil): array
    {
        $grouped = [];

        foreach ($oil->offers as $offer) {
            if (! $offer->is_active) {
                continue;
            }

            $id = $offer->house_id;

            $grouped[$id] ??= [
                'house' => $offer->house,
                'offers' => 0,
                'weighted' => 0.0,
                'ratings' => 0,
            ];

            $grouped[$id]['offers']++;
            $grouped[$id]['weighted'] += (float) $offer->rating_avg * (int) $offer->rating_count;
            $grouped[$id]['ratings'] += (int) $offer->rating_count;
        }

        foreach ($grouped as $id => $row) {
            $grouped[$id]['rating'] = $row['ratings'] > 0 ? round($row['weighted'] / $row['ratings'], 2) : 0.0;
        }

        $rated = array_filter($grouped, fn (array $row) => $row['ratings'] > 0);
        $unrated = array_filter($grouped, fn (array $row) => $row['ratings'] === 0);

        uasort($rated, fn (array $a, array $b) => [$b['rating'], $b['ratings']] <=> [$a['rating'], $a['ratings']]);
        uasort($unrated, fn (array $a, array $b) => strcmp((string) $a['house']?->displayName(), (string) $b['house']?->displayName()));

        $totalRatings = (int) array_sum(array_column($rated, 'ratings'));
        $ranked = $totalRatings >= self::MIN_RATINGS_TO_RANK;

        $best = null;

        if ($ranked && $rated !== []) {
            $top = reset($rated);

            if ($top['ratings'] >= self::MIN_RATINGS_FOR_BEST) {
                $best = $top['house']?->id;
            }
        }

        return [
            'rated' => array_values($rated),
            'unrated' => array_values($unrated),
            'ranked' => $ranked,
            'best' => $best,
            'total_ratings' => $totalRatings,
        ];
    }
}
