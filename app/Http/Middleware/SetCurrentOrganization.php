<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetCurrentOrganization
{
    public function handle(
        Request $request,
        Closure $next
    ): Response {

        // 1. Verify authentication.
        $user = $request->user();

        if (!$user) {
            return redirect()->route('login');
        }

        // 2. Get selected organization ID from session.
        $organizationId = $request->session()->get(
            'current_organization_id'
        );

        $organization = null;

        // 3. Validate the session organization ID.
        if (
            is_numeric($organizationId) &&
            (int) $organizationId > 0
        ) {

            // Verify that the user belongs to the selected organization.
            $organization = $user->organizations()
                ->where(
                    'organizations.id',
                    (int) $organizationId
                )
                ->first();
        }

        // 4. If selection is invalid, clear stale session value.
        if (!$organization) {

            $request->session()->forget(
                'current_organization_id'
            );

            // 5. Automatically select another organization
            // that belongs to the authenticated user.
            $organization = $user->organizations()
                ->orderBy('organizations.id')
                ->first();

            // 6. If the user has no organization, deny access.
            if (!$organization) {

                abort(
                    403,
                    'You are not connected to an organization. Please create an organization or contact an administrator.'
                );
            }

            // 7. Save the valid organization in session.
            $request->session()->put(
                'current_organization_id',
                $organization->id
            );
        }

        // 8. Store verified organization in request attributes.
        $request->attributes->set(
            'currentOrganization',
            $organization
        );

        $request->attributes->set(
            'currentOrganizationId',
            $organization->id
        );

        // 9. Continue request.
        return $next($request);
    }
}
