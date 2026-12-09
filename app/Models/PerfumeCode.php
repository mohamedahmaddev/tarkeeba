<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PerfumeCode extends Model
{
    public const EVIDENCE_POLL = 'poll';

    public const EVIDENCE_COMPARISON = 'comparison';

    public const EVIDENCE_REPEATED = 'repeated';

    public const EVIDENCE_SINGLE = 'single';

    public const EVIDENCE_CANDIDATES = 'candidates';

    public const EVIDENCE_OPEN = 'open';

    protected $fillable = [
        'slug', 'name', 'name_en', 'evidence', 'note_ar', 'note_en',
        'source_note', 'is_seeded', 'position', 'poll_options', 'poll_sample',
        'original_name', 'original_house', 'original_source', 'original_source_type',
    ];

    protected function casts(): array
    {
        return ['is_seeded' => 'boolean', 'poll_options' => 'integer'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function matches(): HasMany
    {
        return $this->hasMany(CodeHouseMatch::class)->orderBy('position')->orderBy('id');
    }

    public function pollMatches()
    {
        return $this->matches->filter(fn (CodeHouseMatch $match) => $match->isPollShare())->values();
    }

    public function mixingMatches()
    {
        return $this->matches->reject(fn (CodeHouseMatch $match) => $match->isPollShare())->values();
    }

    public function hasOriginal(): bool
    {
        return filled($this->original_name);
    }

    public function hasPoll(): bool
    {
        return $this->pollMatches()->isNotEmpty();
    }

    public function isOpen(): bool
    {
        return $this->evidence === self::EVIDENCE_OPEN;
    }

    public function url(): string
    {
        return route('codes.show', $this->slug);
    }

    /** The strength wording shown next to a code, in the site's own words. */
    public function evidenceLabel(): string
    {
        return __('codes.evidence.'.$this->evidence);
    }

    public function evidenceHint(): string
    {
        return __('codes.evidence_hint.'.$this->evidence);
    }

    public function name(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return $locale === 'en' && $this->name_en ? $this->name_en : $this->name;
    }
}
