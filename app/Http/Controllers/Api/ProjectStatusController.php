<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Enums\ProjectStatus;
use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Services\ProjectFinancialService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @group Projects
 */
class ProjectStatusController extends Controller
{
    /**
     * Move project to DEVELOPING status.
     *
     * Validates that milestone totals match the agreed price before allowing transition.
     *
     * @authenticated
     * @response 200 {
     *  "message": "Project moved to DEVELOPING status.",
     *  "project": { "id": 1, "status": "DEVELOPING" }
     * }
     * @response 422 {
     *  "message": "Milestone totals (0.00) do not match the agreed price (1000.00).",
     *  "code": "UNPROCESSABLE_ENTITY"
     * }
     */
    public function startDevelopment(Project $project, ProjectFinancialService $financialService): JsonResponse
    {
        // Business Rule: Validate financials before starting development
        $financialService->validateMilestoneTotals($project);

        $oldStatus = $project->status;
        $project->transitionTo(ProjectStatus::DEVELOPING);
        $project->save();

        event(new \App\Events\ProjectStatusChanged($project, $oldStatus));

        return response()->json([
            'message' => 'Project moved to DEVELOPING status.',
            'project' => $project->fresh(),
        ]);
    }
}
