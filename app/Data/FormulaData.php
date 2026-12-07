<?php

namespace App\Data;

use Illuminate\Http\Request;

readonly class FormulaData
{
    /**
     * @param  array<string, mixed>  $batch
     * @param  array<int, array<string, mixed>>  $components
     * @param  array<int, array<string, mixed>>  $attributes
     * @param  array<string, mixed>  $observation
     * @param  array<int, array<string, mixed>>  $observationAttributes
     */
    public function __construct(
        public string $title,
        public ?int $sectionId,
        public ?int $oilId,
        public ?string $accord,
        public ?string $summary,
        public ?string $description,
        public string $language,
        public array $batch = [],
        public array $components = [],
        public array $attributes = [],
        public array $observation = [],
        public array $observationAttributes = [],
        public ?string $experimentTitle = null,
        public ?string $experimentVariable = null,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $v = $request->validated();

        $components = [];
        foreach ((array) ($v['components'] ?? []) as $row) {
            $name = trim((string) ($row['name'] ?? ''));
            $amountText = trim((string) ($row['amount_text'] ?? ''));
            $amount = $row['amount_value'] ?? null;
            $oilId = ! empty($row['oil_id']) ? (int) $row['oil_id'] : null;
            $offerId = ! empty($row['oil_offer_id']) ? (int) $row['oil_offer_id'] : null;

            if ($name === '' && $amountText === '' && $amount === null && ! $oilId && ! $offerId) {
                continue;
            }

            $components[] = [
                'role' => $row['role'] ?? 'other',
                'name' => $name,
                'oil_id' => $oilId,
                'oil_offer_id' => $offerId,
                'amount_value' => $amount === '' ? null : $amount,
                'unit' => $row['unit'] ?? null,
                'amount_text' => $amountText,
                'density_g_ml' => $row['density_g_ml'] ?? null,
                'note' => $row['note'] ?? null,
            ];
        }

        $attributes = self::attributeRows($v['attributes'] ?? []);
        $observationAttributes = self::attributeRows($v['observation_attributes'] ?? []);

        $observation = [];
        foreach (['observed_at', 'longevity_hours', 'projection', 'sillage', 'colour', 'cloudiness', 'sediment', 'stains', 'skin_reaction', 'would_repeat', 'verdict'] as $key) {
            $value = $v['observation'][$key] ?? null;
            if ($value !== null && $value !== '') {
                $observation[$key] = $value;
            }
        }

        return new self(
            title: (string) $v['title'],
            sectionId: ! empty($v['section_id']) ? (int) $v['section_id'] : null,
            oilId: ! empty($v['oil_id']) ? (int) $v['oil_id'] : null,
            accord: $v['accord'] ?? null,
            summary: $v['summary'] ?? null,
            description: $v['description'] ?? null,
            language: $v['language'] ?? 'ar',
            batch: [
                'label' => $v['batch_label'] ?? null,
                'mixed_on' => $v['mixed_on'] ?? null,
                'bottle_size_value' => $v['bottle_size_value'] ?? null,
                'bottle_size_unit_id' => $v['bottle_size_unit_id'] ?? null,
                'batch_size_value' => $v['batch_size_value'] ?? null,
                'batch_size_unit_id' => $v['batch_size_unit_id'] ?? null,
                'alcohol_type' => $v['alcohol_type'] ?? null,
                'alcohol_abv' => $v['alcohol_abv'] ?? null,
                'water_included' => (bool) ($v['water_included'] ?? false),
                'rest_days' => $v['rest_days'] ?? null,
                'storage_place' => $v['storage_place'] ?? null,
                'temperature_c' => $v['temperature_c'] ?? null,
                'light_exposure' => $v['light_exposure'] ?? null,
                'notes' => $v['batch_notes'] ?? null,
            ],
            components: $components,
            attributes: $attributes,
            observation: $observation,
            observationAttributes: $observationAttributes,
            experimentTitle: $v['experiment_title'] ?? null,
            experimentVariable: $v['experiment_variable'] ?? null,
        );
    }

    public function searchableText(): string
    {
        $parts = [$this->title, $this->summary, $this->description, $this->accord];

        foreach ($this->components as $component) {
            $parts[] = $component['name'] ?? '';
            $parts[] = $component['note'] ?? '';
        }

        return trim(implode(' ', array_filter($parts)));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function attributeRows(mixed $rows): array
    {
        $out = [];

        foreach ((array) $rows as $row) {
            $key = trim((string) ($row['key'] ?? ''));

            if ($key === '') {
                continue;
            }

            $out[] = [
                'key' => $key,
                'value' => $row['value'] ?? null,
                'unit' => $row['unit'] ?? null,
                'group' => $row['group'] ?? 'process',
            ];
        }

        return $out;
    }
}
