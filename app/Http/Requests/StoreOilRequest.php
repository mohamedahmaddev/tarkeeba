<?php

namespace App\Http\Requests;

use App\Rules\HumanTiming;
use Illuminate\Foundation\Http\FormRequest;

class StoreOilRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:90'],
            'name_en' => ['nullable', 'string', 'max:90'],
            'section_id' => ['nullable', 'integer', 'exists:sections,id'],
            'origin' => ['nullable', 'string', 'max:120'],
            'family' => ['nullable', 'string', 'max:64'],
            'description' => ['nullable', 'string', 'max:2000'],
            'nickname' => ['prohibited'],
            'form_time' => ['required', new HumanTiming],
        ];
    }
}
