<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProjectRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'client_id' => [
                'required',
                Rule::exists('users', 'id')->where(function ($query) {
                    $query->where('role', UserRole::CLIENT->value);
                }),
            ],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ];
    }

    public function bodyParameters(): array
    {
        return [
            'client_id' => [
                'description' => 'The ID of the user with "client" role.',
                'example' => 2,
            ],
            'title' => [
                'description' => 'The title of the project.',
                'example' => 'E-commerce Platform v2',
            ],
            'description' => [
                'description' => 'A detailed summary of project scope and requirements.',
                'example' => 'Development of a headless e-commerce site using Laravel and Nuxt.',
            ],
            'payment_term' => [
                'description' => 'The agreed payment terms (FIXED_PRICE, MILESTONES).',
                'example' => 'MILESTONES',
            ],
        ];
    }
}
