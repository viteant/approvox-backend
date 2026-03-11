<?php

namespace App\Http\Requests\Admin;

use App\Enums\ClientStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateClientRequest extends FormRequest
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
            'email' => ['sometimes', 'string', 'email', 'max:255', Rule::unique('users')->ignore($userId)],
            'company_name' => ['sometimes', 'string', 'max:255'],
            'tax_id' => ['sometimes', 'string', 'max:255'],
            'client_status' => ['sometimes', Rule::enum(ClientStatus::class)],
        ];
    }

    public function bodyParameters(): array
    {
        return [
            'name' => [
                'description' => 'The full name of the client contact person.',
                'example' => 'Alice Smith',
            ],
            'email' => [
                'description' => 'The unique business email address for the client.',
                'example' => 'alice.updated@client-corp.com',
            ],
            'company_name' => [
                'description' => 'The legal name of the company.',
                'example' => 'Client Corp LLC',
            ],
            'tax_id' => [
                'description' => 'The corporate tax identification number.',
                'example' => 'TAX-ID-99999',
            ],
            'client_status' => [
                'description' => 'The client status (ACTIVE or INACTIVE).',
                'example' => 'ACTIVE',
            ],
        ];
    }
}
