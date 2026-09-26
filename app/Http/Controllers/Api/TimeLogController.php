<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Project;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @group Financials
 */
class TimeLogController extends Controller
{
    /**
     * Log Time
     *
     * Record hours spent on a specific project.
     * Only allowed for Admin and Team Member roles.
     *
     * @authenticated
     *
     * @urlParam project int required The ID of the project. Example: 1
     *
     * @bodyParam hours_spent float required The number of hours spent. Example: 2.5
     * @bodyParam date date required The date of the work. Example: 2024-03-08
     * @bodyParam description string required Brief description of work done. Example: Bug fixing in Auth module.
     *
     * @response 201 {
     *  "message": "Time logged successfully.",
     *  "data": { "id": 1, "hours_spent": 2.5, "date": "2024-03-08" }
     * }
     */
    public function store(Request $request, Project $project): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        if (! in_array($user->role, [UserRole::ADMIN, UserRole::TEAM_MEMBER])) {
            return response()->json([
                'message' => 'Only admins and team members can log time.',
            ], 403);
        }

        // Status Guard: Only allowed during DEVELOPING or REVIEWING
        if (! in_array($project->status, [\App\Enums\ProjectStatus::DEVELOPING, \App\Enums\ProjectStatus::REVIEWING])) {
            return response()->json([
                'message' => 'Time logs are only allowed during DEVELOPING or REVIEWING statuses.',
            ], 422);
        }

        $validated = $request->validate([
            'hours_spent' => ['required', 'numeric', 'min:0.25'],
            'date' => ['required', 'date'],
            'description' => ['required', 'string'],
        ]);

        $timeLog = $project->timeLogs()->create([
            ...$validated,
            'user_id' => $user->id,
        ]);

        return response()->json([
            'message' => 'Time logged successfully.',
            'data' => $timeLog,
        ], 201);
    }

    /**
     * Project Profitability
     *
     * Get a financial summary for a project, including income, costs, and profit margin.
     *
     * @authenticated
     *
     * @urlParam project int required The ID of the project. Example: 1
     *
     * @response 200 {
     *  "summary": {
     *    "agreed_price": 10000,
     *    "total_cost": 4500,
     *    "gross_profit": 5500,
     *    "margin_percentage": 55
     *  }
     * }
     */
    public function showProfitability(Project $project, \App\Services\Financial\ProfitabilityService $profitabilityService, Request $request): JsonResponse
    {
        if (! $request->user()->isAdmin()) {
            return response()->json([
                'message' => 'This endpoint is only available for administrators.',
            ], 403);
        }

        return response()->json([
            'summary' => $profitabilityService->getProjectSummary($project),
        ]);
    }
}
