<?php

namespace App\Data;

use Illuminate\Http\Request;

readonly class OilData
{
    public function __construct(
        public string $name,
        public ?string $nameEn,
        public ?int $sectionId,
        public ?string $origin,
        public ?string $family,
        public ?string $description,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $validated = $request->validated();

        return new self(
            name: (string) $validated['name'],
            nameEn: $validated['name_en'] ?? null,
            sectionId: isset($validated['section_id']) && $validated['section_id'] !== '' ? (int) $validated['section_id'] : null,
            origin: $validated['origin'] ?? null,
            family: $validated['family'] ?? null,
            description: $validated['description'] ?? null,
        );
    }
}
