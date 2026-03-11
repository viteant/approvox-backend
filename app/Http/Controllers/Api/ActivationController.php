<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Http\Requests\Auth\ActivateRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;

/**
 * @group Authentication
 */
class ActivationController extends Controller
{
    /**
     * Activate client account.
     *
     * Use the signed URL sent to the client's email to set the initial password and activate the account.
     *
     * @bodyParam password string required Min 8 chars. Example: newpassword123
     * @bodyParam password_confirmation string required Must match password. Example: newpassword123
     *
     * @response 200 {
     *  "message": "Account activated successfully. You can now login."
     * }
     */
    public function activate(ActivateRequest $request, User $user): JsonResponse
    {
        $user->update([
            'password' => Hash::make($request->password),
            'is_active' => true,
        ]);

        return response()->json([
            'message' => 'Account activated successfully. You can now login.',
        ]);
    }
}
