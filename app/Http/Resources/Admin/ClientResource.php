<?php

declare(strict_types=1);

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\User
 * 
 * @responseField id integer The unique ID of the client contact.
 * @responseField name string Full name of the contact person.
 * @responseField email string Corporate email address.
 * @responseField companyName string Legal company name.
 * @responseField taxId string Official tax identifier.
 * @responseField status string The client status (active, inactive).
 * @responseField isActive boolean Whether the account is currently active.
 * @responseField createdAt string ISO date of creation.
 */
class ClientResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'companyName' => $this->company_name,
            'taxId' => $this->tax_id,
            'status' => $this->client_status,
            'isActive' => $this->is_active,
            'createdAt' => $this->created_at,
        ];
    }
}
