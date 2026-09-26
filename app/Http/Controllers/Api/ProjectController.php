<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Actions\Projects\CreateProjectAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProjectRequest;
use App\Http\Requests\UpdateProjectRequest;
use App\Http\Resources\ProjectResource;
use App\Models\Project;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

/**
 * @group Projects
 *
 * Endpoints for managing projects.
 */
class ProjectController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('auth:sanctum'),
        ];
    }

    /**
     * List Projects
     *
     * Get a list of all projects.
     * Supports pagination.
     *
     * @authenticated
     *
     * @apiResourceCollection App\Http\Resources\ProjectResource
     *
     * @apiResourceModel App\Models\Project
     */
    public function index(): \Illuminate\Http\Resources\Json\AnonymousResourceCollection
    {
        return ProjectResource::collection(
            Project::with('client')->latest()->paginate()
        );
    }

    /**
     * Create a new project.
     *
     * @authenticated
     *
     * @bodyParam client_id int required The ID of the user with 'client' role. Example: 2
     * @bodyParam title string required The title of the project. Example: Approvox Backend
     * @bodyParam description string required The detailed description. Example: Build a robust multi-tenant SaaS.
     * @bodyParam payment_term string required Payment terms (FIXED_PRICE, MILESTONES). Example: MILESTONES
     *
     * @responseField isLocked bool Indicates if the project is in a terminal state (COMPLETED) or has been signed.
     * @responseField canAcceptAdjustments bool Indicates if the project status allows client feedback.
     *
     * @response 201 {
     *  "data": {
     *    "id": 1,
     *    "title": "Approvox Backend",
     *    "status": "PENDING",
     *    "isLocked": false,
     *    "canAcceptAdjustments": false,
     *    "client": { "id": 2, "name": "Acme Corp" }
     *  }
     * }
     */
    public function store(StoreProjectRequest $request, CreateProjectAction $action): ProjectResource
    {
        $project = $action->execute($request->validated());

        return new ProjectResource($project->load('client'));
    }

    /**
     * Update Project
     *
     * Update general information about a project (title, description).
     * Only admins can edit projects.
     *
     * @authenticated
     *
     * @urlParam project int required The ID of the project. Example: 1
     *
     * @bodyParam title string The new title. Example: Approvox New Title
     * @bodyParam description string The new description. Example: Updated description...
     *
     * @response 200 {
     *  "data": {
     *    "id": 1,
     *    "title": "Approvox New Title",
     *    "status": "PENDING",
     *    "isLocked": false,
     *    "canAcceptAdjustments": false,
     *    "client": { "id": 2, "name": "Acme Corp" }
     *  }
     * }
     */
    public function update(UpdateProjectRequest $request, Project $project): ProjectResource
    {
        $project->update($request->validated());

        return new ProjectResource($project->load('client'));
    }

    /**
     * Soft Delete Project
     *
     * Move a project to the trash and toggle its active status to false.
     *
     * @authenticated
     *
     * @urlParam project int required The ID of the project. Example: 1
     *
     * @response 200 {
     *  "message": "Project soft deleted successfully."
     * }
     */
    public function destroy(Project $project): JsonResponse
    {
        $project->delete();

        return response()->json(['message' => 'Project soft deleted successfully.']);
    }
}
