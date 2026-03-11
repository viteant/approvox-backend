<?php

declare(strict_types=1);

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\User
 * 
 * @responseField id integer The unique ID of the team member.
 * @responseField name string Full name.
 * @responseField email string Email address.
 * @responseField role string The user's role (admin, team_member).
 * @responseField jobTitle string The professional title/tag.
 * @responseField hourlyRate number The hourly rate. Only visible to Administrators.
 * @responseField isActive boolean Whether the account is active.
 * @responseField createdAt string ISO date of creation.
 */
class TeamResource extends JsonResource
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
            'role' => $this->role,
            'jobTitle' => $this->job_title,
            'hourlyRate' => $this->when($request->user()?->isAdmin(), $this->hourly_rate),
            'isActive' => $this->is_active,
            'createdAt' => $this->created_at,
        ];
    }
}
