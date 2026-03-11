<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Enums\UserRole;

class UserPolicy
{
    /**
     * Determine whether the user can view any team members.
     */
    public function viewTeam(User $auth): bool
    {
        return in_array($auth->role, [UserRole::ADMIN, UserRole::TEAM_MEMBER]);
    }

    /**
     * Determine whether the auth user can manage other users.
     */
    public function manage(User $auth, ?User $user = null): bool
    {
        return $auth->role === UserRole::ADMIN;
    }
}
