<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Tip extends Model
{
    /** The groups a tip can sit in, safety first. */
    public const TOPICS = [
        'safety' => 'السلامة',
        'storage' => 'التخزين والتعتيق',
        'ratios' => 'المقادير والنسب',
        'dilution' => 'التخفيف',
        'musk' => 'المسك وحوامله',
        'performance' => 'الثبات والفوحان',
        'mistakes' => 'أخطاء شائعة',
    ];

    protected $fillable = [
        'topic', 'body', 'source_url', 'source_label', 'question_id',
        'is_site_knowledge', 'position', 'is_published', 'is_seeded',
    ];

    protected function casts(): array
    {
        return [
            'is_site_knowledge' => 'boolean',
            'is_published' => 'boolean',
            'is_seeded' => 'boolean',
            'position' => 'integer',
        ];
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    public function topicLabel(): string
    {
        return __('site.tips.topics.'.$this->topic);
    }

    /** The line under the tip: where it came from, or that the site says it. */
    public function sourceText(): ?string
    {
        if ($this->source_url) {
            return $this->source_label ?: parse_url($this->source_url, PHP_URL_HOST);
        }

        return null;
    }

    /** @return array<string, \Illuminate\Support\Collection<int, self>> */
    public static function grouped(): array
    {
        $tips = static::query()
            ->where('is_published', true)
            ->orderBy('position')
            ->orderBy('id')
            ->get()
            ->groupBy('topic');

        $groups = [];

        foreach (array_keys(self::TOPICS) as $topic) {
            $group = $tips->get($topic);

            if ($group !== null && $group->isNotEmpty()) {
                $groups[$topic] = $group;
            }
        }

        // A topic outside the fixed list still shows, at the end, rather than
        // disappearing from the page.
        foreach ($tips as $topic => $group) {
            if (! isset($groups[$topic])) {
                $groups[$topic] = $group;
            }
        }

        return $groups;
    }
}
