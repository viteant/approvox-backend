<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Adjustment;
use App\Models\Project;
use App\Models\User;
use App\Enums\UserRole;

class AdjustmentPolicy
{
    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Adjustment $adjustment): bool
    {
        return $user->id === $adjustment->project->client_id || 
               $user->role === UserRole::ADMIN || 
               $user->id === $adjustment->assigned_to_user_id;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user, Project $project): bool
    {
        return $user->id === $project->client_id && $project->canAcceptAdjustments();
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Adjustment $adjustment): bool
    {
        // Only admin or assigned developer can update status/assignment
        return $user->role === UserRole::ADMIN || $user->id === $adjustment->assigned_to_user_id;
    }
}
