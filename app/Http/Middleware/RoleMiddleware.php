<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(
        Request $request,
        Closure $next,
        string ...$roles
    ): Response {

        // 1. Check authentication.
        $user = $request->user();

        if (!$user) {
            return redirect()->route('login');
        }

        // 2. Ensure allowed roles were supplied.
        if (empty($roles)) {
            abort(403, 'No access roles configured.');
        }

        // 3. Check the user's global role.
        $userRole = $user->role;

        if (
            !is_string($userRole) ||
            !in_array($userRole, $roles, true)
        ) {
            abort(
                403,
                'You are not authorized to access this page.'
            );
        }

        // 4. Continue if authorized.
        return $next($request);
    }
}
