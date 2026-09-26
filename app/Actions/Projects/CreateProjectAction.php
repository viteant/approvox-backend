<?php

declare(strict_types=1);

namespace App\Actions\Projects;

use App\Enums\ProjectStatus;
use App\Models\Project;

class CreateProjectAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data): Project
    {
        return Project::create([
            'client_id' => $data['client_id'],
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'status' => ProjectStatus::PENDING,
            'payment_term' => $data['payment_term'] ?? \App\Enums\PaymentTerm::MILESTONES,
        ]);
    }
}
