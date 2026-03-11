<?php

declare(strict_types=1);

namespace App\Actions\Projects;

use App\Enums\ProjectStatus;
use App\Events\ProjectStatusChanged;
use App\Models\Project;

class TransitionProjectStatusAction
{
    public function execute(Project $project, ProjectStatus $targetStatus): void
    {
        $oldStatus = $project->status;
        $project->transitionTo($targetStatus);
        $project->save();

        event(new ProjectStatusChanged($project, $oldStatus));
    }
}
