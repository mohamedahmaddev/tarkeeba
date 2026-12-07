<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable([
    'sourceable_type', 'sourceable_id', 'url', 'platform', 'region', 'author_label',
    'published_at', 'captured_at', 'note', 'is_seeded',
])]
class Source extends Model
{
    protected function casts(): array
    {
        return [
            'published_at' => 'date',
            'captured_at' => 'date',
            'is_seeded' => 'boolean',
        ];
    }

    public function sourceable(): MorphTo
    {
        return $this->morphTo();
    }

    public function domain(): string
    {
        $host = parse_url($this->url, PHP_URL_HOST) ?: $this->url;

        return preg_replace('/^www\./', '', $host);
    }
}
