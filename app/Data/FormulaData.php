<?php

namespace App\Data;

use Illuminate\Http\Request;

readonly class FormulaData
{
    /**
     * @param  array<int, array{oil_id: ?int, name: ?string, percent: ?float, note: ?string}>  $ingredients
     */
    public function __construct(
        public string $title,
        public ?int $sectionId,
        public ?int $oilId,
        public ?float $oilPercent,
        public ?string $alcoholType,
        public ?float $alcoholPercent,
        public ?float $waterPercent,
        public ?string $additives,
        public ?int $macerationDays,
        public ?string $notes,
        public array $ingredients = [],
    ) {}

    public static function fromRequest(Request $request): self
    {
        $validated = $request->validated();

        $ingredients = [];
        foreach ((array) ($validated['ingredients'] ?? []) as $row) {
            $oilId = isset($row['oil_id']) && $row['oil_id'] !== '' ? (int) $row['oil_id'] : null;
            $name = trim((string) ($row['name'] ?? ''));
            if (! $oilId && $name === '') {
                continue;
            }
            $ingredients[] = [
                'oil_id' => $oilId,
                'name' => $name !== '' ? $name : null,
                'percent' => isset($row['percent']) && $row['percent'] !== '' ? (float) $row['percent'] : null,
                'note' => isset($row['note']) && $row['note'] !== '' ? (string) $row['note'] : null,
            ];
        }

        return new self(
            title: (string) $validated['title'],
            sectionId: isset($validated['section_id']) ? (int) $validated['section_id'] : null,
            oilId: isset($validated['oil_id']) && $validated['oil_id'] !== '' ? (int) $validated['oil_id'] : null,
            oilPercent: self::number($validated['oil_percent'] ?? null),
            alcoholType: $validated['alcohol_type'] ?? null,
            alcoholPercent: self::number($validated['alcohol_percent'] ?? null),
            waterPercent: self::number($validated['water_percent'] ?? null),
            additives: $validated['additives'] ?? null,
            macerationDays: isset($validated['maceration_days']) && $validated['maceration_days'] !== ''
                ? (int) $validated['maceration_days'] : null,
            notes: $validated['notes'] ?? null,
            ingredients: $ingredients,
        );
    }

    public function searchableText(): string
    {
        return trim($this->title.' '.($this->notes ?? '').' '.($this->additives ?? ''));
    }

    private static function number(mixed $value): ?float
    {
        return $value === null || $value === '' ? null : (float) $value;
    }
}
