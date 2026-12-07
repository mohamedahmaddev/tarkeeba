<?php

namespace App\Http\Requests;

use App\Rules\HumanTiming;
use Illuminate\Foundation\Http\FormRequest;

class StoreFormulaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:3', 'max:120'],
            'section_id' => ['nullable', 'integer', 'exists:sections,id'],
            'oil_id' => ['nullable', 'integer', 'exists:oils,id'],
            'accord' => ['nullable', 'string', 'max:120'],
            'summary' => ['nullable', 'string', 'max:400'],
            'description' => ['nullable', 'string', 'max:8000'],
            'language' => ['nullable', 'in:ar,en'],

            'batch_label' => ['nullable', 'string', 'max:120'],
            'mixed_on' => ['nullable', 'date', 'before_or_equal:today'],
            'bottle_size_value' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'bottle_size_unit_id' => ['nullable', 'integer', 'exists:units,id'],
            'batch_size_value' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'batch_size_unit_id' => ['nullable', 'integer', 'exists:units,id'],
            'alcohol_type' => ['nullable', 'string', 'max:120'],
            'alcohol_abv' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'water_included' => ['nullable', 'boolean'],
            'rest_days' => ['nullable', 'integer', 'min:0', 'max:3650'],
            'storage_place' => ['nullable', 'string', 'max:160'],
            'temperature_c' => ['nullable', 'numeric', 'min:-30', 'max:80'],
            'light_exposure' => ['nullable', 'string', 'max:40'],
            'batch_notes' => ['nullable', 'string', 'max:3000'],

            'components' => ['nullable', 'array', 'max:30'],
            'components.*.role' => ['nullable', 'in:oil,alcohol,water,additive,fixative,solvent,other'],
            'components.*.oil_id' => ['nullable', 'integer', 'exists:oils,id'],
            'components.*.oil_offer_id' => ['nullable', 'integer', 'exists:oil_offers,id'],
            'components.*.name' => ['nullable', 'string', 'max:160'],
            'components.*.amount_value' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'components.*.unit' => ['nullable', 'string', 'max:32'],
            'components.*.amount_text' => ['nullable', 'string', 'max:120'],
            'components.*.density_g_ml' => ['nullable', 'numeric', 'min:0.1', 'max:5'],
            'components.*.note' => ['nullable', 'string', 'max:255'],

            'attributes' => ['nullable', 'array', 'max:20'],
            'attributes.*.key' => ['nullable', 'string', 'max:80'],
            'attributes.*.value' => ['nullable', 'string', 'max:500'],
            'attributes.*.unit' => ['nullable', 'string', 'max:40'],
            'attributes.*.group' => ['nullable', 'in:process,storage,environment,outcome,other'],

            'observation' => ['nullable', 'array'],
            'observation.observed_at' => ['nullable', 'date'],
            'observation.longevity_hours' => ['nullable', 'numeric', 'min:0', 'max:72'],
            'observation.projection' => ['nullable', 'integer', 'min:1', 'max:5'],
            'observation.sillage' => ['nullable', 'integer', 'min:1', 'max:5'],
            'observation.colour' => ['nullable', 'string', 'max:60'],
            'observation.cloudiness' => ['nullable', 'in:clear,slight,cloudy,sediment'],
            'observation.sediment' => ['nullable', 'boolean'],
            'observation.stains' => ['nullable', 'boolean'],
            'observation.skin_reaction' => ['nullable', 'string', 'max:160'],
            'observation.would_repeat' => ['nullable', 'boolean'],
            'observation.verdict' => ['nullable', 'string', 'max:2000'],

            'experiment_title' => ['nullable', 'string', 'max:120'],
            'experiment_variable' => ['nullable', 'string', 'max:120'],

            'nickname' => ['prohibited'],
            'form_time' => ['required', new HumanTiming],
        ];
    }
}
