<?php

namespace App\Services;

use App\Models\Oil;
use App\Models\OilOffer;
use Illuminate\Support\Collection;

class DuplicateGuard
{
    public function similarOils(string $name, ?int $excludeId = null, int $limit = 5): Collection
    {
        $needle = $this->normalise($name);

        if ($needle === '') {
            return collect();
        }

        return Oil::query()
            ->when($excludeId, fn ($q) => $q->where('id', '!=', $excludeId))
            ->get(['id', 'slug', 'name', 'name_en'])
            ->map(fn (Oil $oil) => [
                'oil' => $oil,
                'score' => max(
                    $this->similarity($needle, $this->normalise($oil->name)),
                    $this->similarity($needle, $this->normalise((string) $oil->name_en)),
                ),
            ])
            ->filter(fn ($row) => $row['score'] >= 70)
            ->sortByDesc('score')
            ->take($limit)
            ->values();
    }

    public function similarOffers(string $label, ?int $oilId = null, ?int $houseId = null, ?int $excludeId = null, int $limit = 5): Collection
    {
        $needle = $this->normalise($label);

        if ($needle === '') {
            return collect();
        }

        return OilOffer::query()
            ->with(['oil:id,slug,name,name_en', 'house:id,name'])
            ->when($oilId, fn ($q) => $q->where('oil_id', $oilId))
            ->when($excludeId, fn ($q) => $q->where('id', '!=', $excludeId))
            ->get()
            ->map(fn (OilOffer $offer) => [
                'offer' => $offer,
                'score' => $this->similarity($needle, $this->normalise($offer->label())),
            ])
            ->filter(fn ($row) => $row['score'] >= 70 || ($houseId && $row['offer']->house_id === $houseId))
            ->sortByDesc('score')
            ->take($limit)
            ->values();
    }

    public function normalise(?string $value): string
    {
        $value = (string) $value;
        $value = preg_replace('/[\x{064B}-\x{065F}\x{0670}]/u', '', $value);
        $value = str_replace(['أ', 'إ', 'آ', 'ٱ'], 'ا', (string) $value);
        $value = str_replace('ى', 'ي', (string) $value);
        $value = str_replace('ة', 'ه', (string) $value);
        $value = preg_replace('/[^\p{L}\p{N} ]+/u', ' ', (string) $value);
        $value = preg_replace('/\s+/u', ' ', (string) $value);

        return mb_strtolower(trim((string) $value));
    }

    private function similarity(string $a, string $b): float
    {
        if ($a === '' || $b === '') {
            return 0;
        }

        if ($a === $b) {
            return 100;
        }

        similar_text($a, $b, $percent);

        if (str_contains($b, $a) || str_contains($a, $b)) {
            $percent = max($percent, 80);
        }

        return (float) $percent;
    }
}
