<?php

namespace App\Http\Requests;

use App\Rules\HumanTiming;
use Illuminate\Foundation\Http\FormRequest;

class StoreOfferRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'house_id' => ['required', 'integer', 'exists:houses,id'],
            'label' => ['nullable', 'string', 'max:90'],
            'concentration' => ['nullable', 'string', 'max:64'],
            'size_ml' => ['nullable', 'integer', 'min:1', 'max:5000'],
            'price' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'currency' => ['nullable', 'string', 'max:8'],
            'url' => ['nullable', 'url', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'nickname' => ['prohibited'],
            'form_time' => ['required', new HumanTiming],
        ];
    }
}
