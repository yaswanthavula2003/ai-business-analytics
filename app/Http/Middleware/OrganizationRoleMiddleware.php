<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class OrganizationRoleMiddleware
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

        // 2. Get the selected organization.
        $organizationId = $request->attributes->get(
            'currentOrganizationId'
        );

        // Fallback to session if the ID attribute is unavailable.
        if (!$organizationId) {
            $organizationId = $request->session()->get(
                'current_organization_id'
            );
        }

        if (
            !is_numeric($organizationId) ||
            (int) $organizationId < 1
        ) {
            abort(403, 'No valid organization selected.');
        }

        // 3. Verify that the user belongs to this organization.
        $organization = $user->organizations()
            ->where('organizations.id', (int) $organizationId)
            ->first();

        if (!$organization) {
            abort(403, 'You are not a member of this organization.');
        }

        // 4. Check organization-specific role.
        $userRole = $organization->pivot->role;

        if (
            empty($roles) ||
            !in_array($userRole, $roles, true)
        ) {
            abort(
                403,
                'You do not have permission to access this feature.'
            );
        }

        // 5. Make the verified organization available to controllers.
        $request->attributes->set(
            'currentOrganization',
            $organization
        );

        $request->attributes->set(
            'currentOrganizationId',
            $organization->id
        );

        return $next($request);
    }
}
