<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Actions\Projects\CreateProjectAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProjectRequest;
use Illuminate\Http\JsonResponse;

use App\Http\Resources\ProjectResource;

/**
 * @group Projects
 *
 * Endpoints for managing projects.
 */
class ProjectController extends Controller
{
    /**
     * Create a new project.
     *
     * @authenticated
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
}
