<?php

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Http\Request;

class Authenticate extends Middleware
{
    /**
     * Get the path the user should be redirected to when they are not authenticated.
     *
     * For API, we return JSON instead of redirecting to a route
     */
    protected function redirectTo(Request $request): ?string
    {
        // Return null to prevent redirect - exception will be caught by handler
        return null;
    }

    /**
     * Handle an unauthenticated user.
     *
     * Override parent method to return JSON response directly
     */
    protected function unauthenticated($request, array $guards)
    {
        return response()->json([
            'success' => false,
            'message' => 'Session expired. Please login again.',
            'error_code' => 'SESSION_EXPIRED'
        ], 401);
    }
}
