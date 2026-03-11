<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTeamRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $userId = $this->route('user')?->id;
        
        return [
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'string', 'email', 'max:255', \Illuminate\Validation\Rule::unique('users')->ignore($userId)],
            'role' => ['sometimes', \Illuminate\Validation\Rule::enum(\App\Enums\UserRole::class)->except([\App\Enums\UserRole::CLIENT])],
            'job_title' => ['sometimes', 'string', 'max:255'],
            'hourly_rate' => [
                'sometimes',
                'numeric',
                'min:0'
            ],
        ];
    }

    public function bodyParameters(): array
    {
        return [
            'name' => [
                'description' => 'The full name of the team member.',
                'example' => 'John Doe',
            ],
            'email' => [
                'description' => 'A unique email address for the user.',
                'example' => 'john.doe.updated@approvox.com',
            ],
            'role' => [
                'description' => 'The internal role (admin, team_member).',
                'example' => 'admin',
            ],
            'job_title' => [
                'description' => 'The professional title or designation.',
                'example' => 'Backend Architect',
            ],
            'hourly_rate' => [
                'description' => 'The billable hourly rate. Only administrators can effectively update this field.',
                'example' => 85.00,
            ],
        ];
    }
}
