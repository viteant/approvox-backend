<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Enums\AdjustmentStatus;
use App\Enums\AdjustmentType;
use App\Http\Controllers\Controller;
use App\Http\Resources\AdjustmentResource;
use App\Models\Adjustment;
use App\Models\Project;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

/**
 * @group Adjustments
 *
 * Endpoints for managing project adjustments (feedback loop/Kanban).
 */
class AdjustmentController extends Controller implements HasMiddleware
{
    use AuthorizesRequests;

    public static function middleware(): array
    {
        return [
            new Middleware('auth:sanctum'),
        ];
    }

    /**
     * List Adjustments
     *
     * Get all adjustments (feedback items) for a specific project.
     *
     * @authenticated
     *
     * @apiResourceCollection App\Http\Resources\AdjustmentResource
     *
     * @apiResourceModel App\Models\Adjustment
     *
     * @urlParam project int required The ID of the project. Example: 1
     */
    public function index(Project $project): \Illuminate\Http\Resources\Json\AnonymousResourceCollection
    {
        return AdjustmentResource::collection(
            $project->adjustments()->with(['reportedByClient', 'assignedToUser'])->get()
        );
    }

    /**
     * Create Adjustment
     *
     * Create a new client feedback item (adjustment) for a project.
     * Only allowed if the project status permits client feedback (e.g., REVIEWING).
     *
     * @authenticated
     *
     * @apiResource App\Http\Resources\AdjustmentResource
     *
     * @apiResourceModel App\Models\Adjustment
     *
     * @urlParam project int required The ID of the project. Example: 1
     *
     * @bodyParam title string required The short title of the adjustment. Example: Fix header alignment.
     * @bodyParam type string required The type of adjustment (CORRECTION or SUGGESTION). Example: CORRECTION
     * @bodyParam description string required Detailed explanation of the requested change. Example: The header alignment is off by 5px on mobile.
     * @bodyParam files file[] Optional attachments (images or PDFs).
     *
     * @response 201 {
     *  "data": {
     *    "id": 1,
     *    "title": "Fix header alignment",
     *    "type": "CORRECTION",
     *    "status": "PENDING"
     *  }
     * }
     */
    public function store(Request $request, Project $project): AdjustmentResource
    {
        $this->authorize('create', [Adjustment::class, $project]);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'type' => ['required', \Illuminate\Validation\Rule::enum(AdjustmentType::class)],
            'description' => ['required', 'string'],
            'canvas_data' => ['sometimes', 'nullable', 'array'],
            'files' => ['sometimes', 'array'],
            'files.*' => ['file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $adjustment = $project->adjustments()->create([
            'title' => $validated['title'],
            'type' => $validated['type'],
            'description' => $validated['description'],
            'canvas_data' => $validated['canvas_data'] ?? null,
            'status' => AdjustmentStatus::PENDING,
            'reported_by_client_id' => $request->user()->id,
        ]);

        if ($request->hasFile('files')) {
            foreach ($request->file('files') as $file) {
                $path = $file->store('adjustments', 'public');

                $adjustment->attachments()->create([
                    'file_path' => $path,
                    'file_name' => $file->getClientOriginalName(),
                    'file_type' => $file->getClientMimeType(),
                    'file_size' => $file->getSize(),
                ]);
            }
        }

        event(new \App\Events\AdjustmentCreated($adjustment));

        return new AdjustmentResource($adjustment->load(['reportedByClient', 'attachments']));
    }

    /**
     * Update Adjustment
     *
     * Update the status or assignment of an adjustment.
     * Used by Admin or Assigned User to move adjustments through the Kanban board.
     *
     * @authenticated
     *
     * @apiResource App\Http\Resources\AdjustmentResource
     *
     * @apiResourceModel App\Models\Adjustment
     *
     * @urlParam adjustment int required The ID of the adjustment. Example: 1
     *
     * @bodyParam status string The new status (PENDING, IN_PROGRESS, RESOLVED). Example: IN_PROGRESS
     * @bodyParam assigned_to_user_id int The ID of the team member assigned to fix this. Example: 3
     *
     * @response 200 {
     *  "data": {
     *    "id": 1,
     *    "status": "IN_PROGRESS",
     *    "assignedToUser": { "id": 3, "name": "Dev User" }
     *  }
     * }
     */
    public function update(Request $request, Adjustment $adjustment): AdjustmentResource
    {
        $this->authorize('update', $adjustment);

        $validated = $request->validate([
            'status' => ['sometimes', \Illuminate\Validation\Rule::enum(AdjustmentStatus::class)],
            'assigned_to_user_id' => ['sometimes', 'nullable', 'exists:users,id'],
            'canvas_data' => ['sometimes', 'nullable', 'array'],
        ]);

        $oldStatus = $adjustment->status;
        $adjustment->update($validated);

        if ($adjustment->fresh()->status === AdjustmentStatus::RESOLVED && $oldStatus !== AdjustmentStatus::RESOLVED) {
            event(new \App\Events\AdjustmentResolved($adjustment));
        }

        return new AdjustmentResource($adjustment->load(['reportedByClient', 'assignedToUser']));
    }
}
