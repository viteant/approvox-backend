<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\ClientResource;
use App\Models\User;
use App\Enums\UserRole;
use App\Enums\ClientStatus;
use App\Enums\ProjectStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Http\Requests\Admin\StoreClientRequest;
use App\Http\Requests\Admin\UpdateClientRequest;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use App\Mail\AdminProvisionedMail; // Reusing logic or creating new welcome mail if needed

/**
 * @group Admin / Client Management
 */
class ClientController extends Controller
{
    /**
     * List Clients
     * 
     * Get a list of all clients in the system.
     * Supports searching, sorting, and pagination.
     * 
     * @authenticated
     * @queryParam search string Filter by name, email, company name, or tax ID. Example: Acme
     * @queryParam is_active boolean Filter by active status. Omit to return all. Example: true
     * @queryParam sort_by string Field to sort by (name, company_name, client_status, is_active, created_at). Default: created_at. Example: company_name
     * @queryParam sort_order string Sort direction (asc, desc). Default: desc. Example: asc
     * @queryParam per_page integer Items per page. Default: 15. Example: 25
     * 
     * @apiResourceCollection App\Http\Resources\Admin\ClientResource
     * @apiResourceModel App\Models\User
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('manage', User::class);

        $query = User::clients();

        // Search
        if ($request->has('search')) {
            $search = $request->get('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('company_name', 'like', "%{$search}%")
                    ->orWhere('tax_id', 'like', "%{$search}%");
            });
        }

        // Filter by is_active
        if ($request->has('is_active')) {
            $query->where('is_active', filter_var($request->get('is_active'), FILTER_VALIDATE_BOOLEAN));
        }

        // Sort
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');

        $allowedSorts = ['name', 'company_name', 'client_status', 'is_active', 'created_at'];
        if (in_array($sortBy, $allowedSorts)) {
            $query->orderBy($sortBy, $sortOrder === 'asc' ? 'asc' : 'desc');
        }

        return ClientResource::collection(
            $query->paginate($request->get('per_page', 15))
        );
    }

    /**
     * Create Client
     * 
     * Create a new client. This will auto-generate a password and send a welcome email.
     * 
     * @authenticated
     * 
     * @apiResource App\Http\Resources\Admin\ClientResource
     * @apiResourceModel App\Models\User
     */
    public function store(StoreClientRequest $request): ClientResource
    {
        $validated = $request->validated();

        $password = \Illuminate\Support\Str::random(12);

        $user = User::create([
            ...$validated,
            'role' => UserRole::CLIENT,
            'password' => Hash::make($password),
            'is_active' => true,
            'force_password_change' => true,
            'client_status' => ClientStatus::ACTIVE,
        ]);

        // Trigger welcome email (reusing the template logic)
        Mail::to($user->email)->send(new AdminProvisionedMail($user->name, $user->email, $password));

        return new ClientResource($user);
    }

    /**
     * Update Client
     *
     * Update an existing client's profile information. All fields are optional (PATCH semantics).
     * You can also change the `client_status` to re-activate or deactivate a client through this endpoint.
     *
     * @authenticated
     * @urlParam user int required The ID of the client to update. Example: 2
     *
     * @bodyParam name string The full name of the client contact person. Example: Alice Smith
     * @bodyParam email string The unique business email address. Example: alice.updated@client-corp.com
     * @bodyParam company_name string The legal name of the company. Example: Client Corp LLC
     * @bodyParam tax_id string The corporate tax identification number. Example: TAX-ID-99999
     * @bodyParam client_status string The client status (`ACTIVE` or `INACTIVE`). Example: ACTIVE
     *
     * @apiResource App\Http\Resources\Admin\ClientResource
     * @apiResourceModel App\Models\User
     *
     * @response 403 {
     *  "message": "User is not a client."
     * }
     */
    public function update(UpdateClientRequest $request, User $user): ClientResource
    {
        $this->authorize('manage', User::class);

        if (!$user->isClient()) {
            abort(403, 'User is not a client.');
        }

        $user->update($request->validated());

        return new ClientResource($user);
    }

    /**
     * Deactivate Client
     * 
     * Deactivate a client instead of deleting them. 
     * This will automatically transition all their active projects to `CANCELLED`.
     * 
     * @authenticated
     * 
     * @response 200 {
     *  "message": "Client deactivated successfully."
     * }
     * @response 403 {
     *  "message": "User is not a client."
     * }
     */
    public function destroy(User $user): JsonResponse
    {
        $this->authorize('manage', $user);

        if (!$user->role || $user->role->value !== UserRole::CLIENT->value) {
            return response()->json(['message' => 'User is not a client.'], 403);
        }

        $user->update([
            'is_active' => false,
            'client_status' => ClientStatus::INACTIVE,
        ]);

        $user->activeProjects()->update(['status' => ProjectStatus::CANCELLED]);

        return response()->json(['message' => 'Client deactivated successfully.']);
    }

    /**
     * Reset Client Password
     *
     * Force a password reset for a client. A new random password will be generated,
     * emailed to the client, and they will be forced to change it on their next login.
     *
     * @authenticated
     * @urlParam user int required The ID of the client. Example: 2
     * 
     * @response 200 {
     *  "message": "Password reset successfully. An email has been sent to the client."
     * }
     */
    public function resetPassword(User $user): JsonResponse
    {
        $this->authorize('manage', User::class);

        if (!$user->isClient()) {
            return response()->json(['message' => 'User is not a client.'], 403);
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
            'message' => 'Password reset successfully. An email has been sent to the client.',
        ]);
    }
}
