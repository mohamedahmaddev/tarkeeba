<?php

namespace App\Http\Requests;

use App\Rules\HumanTiming;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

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
            'oil_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'alcohol_type' => ['nullable', 'string', 'max:64'],
            'alcohol_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'water_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'additives' => ['nullable', 'string', 'max:500'],
            'maceration_days' => ['nullable', 'integer', 'min:0', 'max:3650'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'ingredients' => ['nullable', 'array', 'max:12'],
            'ingredients.*.oil_id' => ['nullable', 'integer', 'exists:oils,id'],
            'ingredients.*.name' => ['nullable', 'string', 'max:80'],
            'ingredients.*.percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'ingredients.*.note' => ['nullable', 'string', 'max:120'],
            'nickname' => ['prohibited'],
            'form_time' => ['required', new HumanTiming],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $total = (float) $this->input('oil_percent', 0)
                + (float) $this->input('alcohol_percent', 0)
                + (float) $this->input('water_percent', 0);

            if ($total > 100.01) {
                $validator->errors()->add('oil_percent', __('site.errors.over_100', ['total' => number_format($total, 1)]));
            }
        });
    }
}
