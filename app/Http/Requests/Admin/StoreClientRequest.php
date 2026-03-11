<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreClientRequest extends FormRequest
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
            'company_name' => ['required', 'string', 'max:255'],
            'tax_id' => ['required', 'string', 'max:255'],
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
                'example' => 'alice@client-corp.com',
            ],
            'company_name' => [
                'description' => 'The legal name of the company.',
                'example' => 'Client Corp LLC',
            ],
            'tax_id' => [
                'description' => 'The corporate tax identification number.',
                'example' => 'TAX-ID-12345',
            ],
        ];
    }
}
