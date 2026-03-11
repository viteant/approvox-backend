<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class ActivateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'password_confirmation' => ['required', 'string'],
        ];
    }

    public function bodyParameters(): array
    {
        return [
            'password' => [
                'description' => 'The new password to set for the account.',
                'example' => 'new_secure_password',
            ],
            'password_confirmation' => [
                'description' => 'Confirmation of the new password.',
                'example' => 'new_secure_password',
            ],
        ];
    }
}
