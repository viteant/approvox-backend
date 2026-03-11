<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePasswordRequest extends FormRequest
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
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'password_confirmation' => ['required', 'string'],
        ];
    }

    public function bodyParameters(): array
    {
        return [
            'current_password' => [
                'description' => 'The current password of the user.',
                'example' => 'old_secret_123',
            ],
            'password' => [
                'description' => 'The new password to set.',
                'example' => 'super_secret_456',
            ],
            'password_confirmation' => [
                'description' => 'Confirmation of the new password.',
                'example' => 'super_secret_456',
            ],
        ];
    }
}
