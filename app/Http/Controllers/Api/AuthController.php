<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\UpdatePasswordRequest;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * @group Authentication
 *
 * Endpoints for user authentication and session management.
 */
class AuthController extends Controller
{
    /**
     * Authenticate user and return token.
     *
     * @bodyParam email string required The email of the user. Example: client@approvox.com
     * @bodyParam password string required The password of the user. Example: password
     *
     * @response 200 {
     *  "access_token": "1|laravel_sanctum_token...",
     *  "token_type": "Bearer"
     * }
     * @response 401 {
     *  "message": "These credentials do not match our records.",
     *  "code": "UNAUTHENTICATED"
     * }
     * @response 403 {
     *  "message": "Your account is not active.",
     *  "code": "FORBIDDEN"
     * }
     */
    public function login(LoginRequest $request): JsonResponse
    {
        if (! Auth::attempt($request->only('email', 'password'))) {
            throw ValidationException::withMessages([
                'email' => [__('auth.failed')],
            ]);
        }

        $user = Auth::user();

        if (! $user->is_active) {
            return response()->json([
                'message' => 'Your account is not active.',
            ], 403);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'access_token' => $token,
            'token_type' => 'Bearer',
        ]);
    }

    /**
     * Get the authenticated user details.
     *
     * @authenticated
     *
     * @response 200 {
     *  "data": {
     *      "id": 1,
     *      "name": "Vicente Chiriguaya",
     *      "email": "vchiriguayam@hotmail.com",
     *      "role": "admin",
     *      "jobTitle": "Agency Owner",
     *      "forcePasswordChange": true
     *  }
     * }
     */
    public function me(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    /**
     * Update the authenticated user's password.
     *
     * @authenticated
     *
     * @bodyParam current_password string required The current password of the user. Example: E24bvHYMbAhp
     * @bodyParam password string required The new password. Example: new-password-123
     * @bodyParam password_confirmation string required The confirmation of the new password. Example: new-password-123
     *
     * @response 200 {
     *  "message": "Password updated successfully."
     * }
     * @response 422 {
     *  "message": "The given data was invalid.",
     *  "errors": {
     *      "current_password": ["The current password is incorrect."],
     *      "password": ["The password confirmation does not match."]
     *  }
     * }
     */
    public function updatePassword(UpdatePasswordRequest $request): JsonResponse
    {
        $user = $request->user();

        $user->update([
            'password' => \Illuminate\Support\Facades\Hash::make($request->password),
            'force_password_change' => false,
        ]);

        return response()->json([
            'message' => 'Password updated successfully.',
        ]);
    }

    /**
     * User Login
     *
     * Authenticate a user and return a Bearer token.
     *
     * @response 200 {
     *  "token": "1|abc123yz...",
     *  "message": "Login successful"
     * }
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Log out successfully.',
        ]);
    }
}
