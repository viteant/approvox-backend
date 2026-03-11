<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreTeamRequest extends FormRequest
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
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'role' => ['required', \Illuminate\Validation\Rule::enum(\App\Enums\UserRole::class)->except([\App\Enums\UserRole::CLIENT])],
            'job_title' => ['required', 'string', 'max:255'],
            'hourly_rate' => ['required', 'numeric', 'min:0'],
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
                'example' => 'john.doe@approvox.com',
            ],
            'role' => [
                'description' => 'The internal role (admin, team_member).',
                'example' => 'team_member',
            ],
            'job_title' => [
                'description' => 'The professional title or designation.',
                'example' => 'Senior Backend Developer',
            ],
            'hourly_rate' => [
                'description' => 'The billable hourly rate.',
                'example' => 75.00,
            ],
        ];
    }
}
