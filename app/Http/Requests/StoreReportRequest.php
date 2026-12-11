<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $isOil = $this->route('type') === 'oil';
        $keys = array_keys(__('site.report.reasons'));
        if (! $isOil) {
            $keys = array_diff($keys, ['description']);
        }

        return [
            'reason' => ['required', 'string', Rule::in($keys)],
            'details' => ['required_if:reason,description', 'nullable', 'string', 'max:1000'],
        ];
    }
}
