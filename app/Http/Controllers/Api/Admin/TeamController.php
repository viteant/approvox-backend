<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreTeamRequest;
use App\Http\Requests\Admin\UpdateTeamRequest;
use App\Http\Resources\Admin\TeamResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Hash;

/**
 * @group Admin / Team Management
 */
class TeamController extends Controller
{
    /**
     * List Team Members
     *
     * Get a list of all internal team members (Admins and Team Members).
     * Supports searching, sorting, and pagination.
     *
     * @authenticated
     *
     * @queryParam search string Filter by name, email, or job title. Example: dev
     * @queryParam is_active boolean Filter by active status. Omit to return all. Example: true
     * @queryParam sort_by string Field to sort by (name, email, role, is_active, job_title, created_at). Default: created_at. Example: name
     * @queryParam sort_order string Sort direction (asc, desc). Default: desc. Example: asc
     * @queryParam per_page integer Items per page. Default: 15. Example: 25
     *
     * @apiResourceCollection App\Http\Resources\Admin\TeamResource
     *
     * @apiResourceModel App\Models\User
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewTeam', User::class);

        $query = User::team();

        // Search
        if ($request->has('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('job_title', 'like', "%{$search}%");
            });
        }

        // Filter by is_active
        if ($request->has('is_active')) {
            $query->where('is_active', filter_var($request->input('is_active'), FILTER_VALIDATE_BOOLEAN));
        }

        // Sort
        $sortBy = $request->input('sort_by', 'created_at');
        $sortOrder = $request->input('sort_order', 'desc');

        $allowedSorts = ['name', 'email', 'role', 'is_active', 'job_title', 'created_at'];
        if (in_array($sortBy, $allowedSorts)) {
            $query->orderBy($sortBy, $sortOrder === 'asc' ? 'asc' : 'desc');
        }

        return TeamResource::collection(
            $query->paginate($request->input('per_page', 15))
        );
    }

    /**
     * Create Team Member
     *
     * Create a new internal team member. An auto-generated password will be created,
     * and the user will be forced to change it on first login.
     *
     * @authenticated
     *
     * @apiResource App\Http\Resources\Admin\TeamResource
     *
     * @apiResourceModel App\Models\User
     */
    public function store(StoreTeamRequest $request): TeamResource
    {
        $validated = $request->validated();

        $user = User::create([
            ...$validated,
            'password' => Hash::make(\Illuminate\Support\Str::random(12)),
            'is_active' => true,
            'force_password_change' => true,
        ]);

        return new TeamResource($user);
    }

    /**
     * Update Team Member
     *
     * Update an existing team member's profile. All fields are optional (PATCH semantics).
     * Only Administrators can update the `hourly_rate` field; this field will be silently
     * ignored for non-admin users.
     *
     * @authenticated
     *
     * @urlParam user int required The ID of the team member to update. Example: 3
     *
     * @bodyParam name string The full name of the team member. Example: Jane Doe
     * @bodyParam email string A unique email address. Example: jane.updated@approvox.com
     * @bodyParam role string The internal role (`admin` or `team_member`). Example: team_member
     * @bodyParam job_title string The professional title or designation. Example: Backend Architect
     * @bodyParam hourly_rate number The billable hourly rate (Admin only). Example: 95.00
     *
     * @apiResource App\Http\Resources\Admin\TeamResource
     *
     * @apiResourceModel App\Models\User
     *
     * @response 403 {
     *  "message": "This action is unauthorized."
     * }
     */
    public function update(UpdateTeamRequest $request, User $user): TeamResource
    {
        $validated = $request->validated();

        // Only Admin can change hourly_rate
        if (! $request->user()->isAdmin() && isset($validated['hourly_rate'])) {
            unset($validated['hourly_rate']);
        }

        $user->update($validated);

        return new TeamResource($user);
    }

    /**
     * Offboard Team Member
     *
     * Unactive a team member. This preserves their history in the system.
     * Members with active time logs cannot be deleted (returns 422).
     *
     * @authenticated
     *
     * @response 200 {
     *  "message": "Team member offboarded successfully."
     * }
     * @response 422 {
     *  "message": "Cannot delete user with active time logs.",
     *  "code": "ACTIVE_LOGS_FOUND"
     * }
     * @response 403 {
     *  "message": "This action is unauthorized."
     * }
     */
    public function destroy(User $user): JsonResponse
    {
        $this->authorize('manage', $user);

        // Check for active time logs
        if ($user->timeLogs()->exists()) {
            return response()->json([
                'message' => 'Cannot delete user with active time logs.',
                'code' => 'ACTIVE_LOGS_FOUND',
            ], 422);
        }

        $user->is_active = false;
        $user->save();
        $user->delete();

        return response()->json([
            'message' => 'Team member offboarded successfully.',
        ]);
    }

    /**
     * Reset Team Member Password
     *
     * Force a password reset for a team member. A new random password will be generated,
     * emailed to the user, and they will be forced to change it on their next login.
     *
     * @authenticated
     *
     * @urlParam user int required The ID of the team member. Example: 3
     *
     * @response 200 {
     *  "message": "Password reset successfully. An email has been sent to the user."
     * }
     */
    public function resetPassword(User $user): JsonResponse
    {
        $this->authorize('manage', $user);

        if (! $user->isTeamMember() && (! $user->isAdmin() || $user->id !== $user->id)) {
            return response()->json(['message' => 'User is not a team member.'], 403);
        }

        $newPassword = \Illuminate\Support\Str::random(12);

        $user->update([
            'password' => \Illuminate\Support\Facades\Hash::make($newPassword),
            'force_password_change' => true,
        ]);

        \Illuminate\Support\Facades\Mail::to($user->email)->send(new \App\Mail\PasswordResetMail(
            name: $user->name,
            password: $newPassword,
        ));

        return response()->json([
            'message' => 'Password reset successfully. An email has been sent to the user.',
        ]);
    }
}
