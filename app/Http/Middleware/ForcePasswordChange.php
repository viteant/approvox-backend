<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ForcePasswordChange
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->force_password_change) {
            // Allow password update and logout
            if ($request->is('api/user/password') || $request->is('api/logout')) {
                return $next($request);
            }

            return response()->json([
                'message' => 'Please change your password before proceeding.',
                'code' => 'FORCE_PASSWORD_CHANGE',
            ], 403);
        }

        return $next($request);
    }
}
