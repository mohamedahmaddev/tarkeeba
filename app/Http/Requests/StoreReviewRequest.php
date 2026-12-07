<?php

namespace App\Http\Requests;

use App\Rules\HumanTiming;
use Illuminate\Foundation\Http\FormRequest;

class StoreReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'title' => ['nullable', 'string', 'max:100'],
            'body' => ['nullable', 'string', 'min:10', 'max:2000'],
            'nickname' => ['prohibited'],
            'form_time' => ['required', new HumanTiming],
        ];
    }

    public function messages(): array
    {
        return ['body.min' => __('site.errors.review_too_short')];
    }
}
