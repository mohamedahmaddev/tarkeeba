<?php

namespace App\Http\Requests\Auth;

use App\Rules\HumanTiming;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:60'],
            'username' => ['required', 'string', 'min:3', 'max:24', 'alpha_dash', 'unique:users,username'],
            'email' => ['required', 'string', 'email', 'max:120', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'nickname' => ['prohibited'],
            'form_time' => ['required', new HumanTiming],
        ];
    }

    public function messages(): array
    {
        return [
            'nickname.prohibited' => __('site.errors.spam_suspected'),
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->username)) {
            $this->merge(['username' => mb_strtolower(trim($this->username))]);
        }
    }
}
