<?php

namespace App\Data;

use Illuminate\Http\Request;

readonly class ReviewData
{
    public function __construct(
        public int $rating,
        public ?string $title = null,
        public ?string $body = null,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $validated = $request->validated();

        return new self(
            rating: (int) $validated['rating'],
            title: $validated['title'] ?? null,
            body: $validated['body'] ?? null,
        );
    }

    public function searchableText(): string
    {
        return trim(($this->title ?? '').' '.($this->body ?? ''));
    }
}
