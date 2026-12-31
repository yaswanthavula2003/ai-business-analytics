<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class SetCurrentOrganization
{
    public function handle(
        Request $request,
        Closure $next
    ): Response {

        $user = $request->user();

        if (!$user) {
            return redirect()->route('login');
        }

        $organizationId = $request->session()->get(
            'current_organization_id'
        );

        // Get actual organization memberships.
        $organizationIds = $user->organizations()
            ->pluck('organizations.id')
            ->toArray();

        // Send diagnostic directly to Render logs.
        Log::channel('stderr')->info(
            'Organization Middleware Diagnostic',
            [
                'user_id' => $user->id,
                'email' => $user->email,
                'organization_ids' => $organizationIds,
                'session_organization_id' => $organizationId,
            ]
        );

        $organization = null;

        if (
            is_numeric($organizationId) &&
            (int) $organizationId > 0
        ) {
            $organization = $user->organizations()
                ->where(
                    'organizations.id',
                    (int) $organizationId
                )
                ->first();
        }

        if (!$organization) {

            $request->session()->forget(
                'current_organization_id'
            );

            $organization = $user->organizations()
                ->orderBy('organizations.id')
                ->first();

            if (!$organization) {

                Log::channel('stderr')->error(
                    'Organization membership lookup failed',
                    [
                        'user_id' => $user->id,
                        'organization_ids' => $organizationIds,
                    ]
                );

                abort(
                    403,
                    'You are not connected to an organization. Please create an organization or contact an administrator.'
                );
            }

            $request->session()->put(
                'current_organization_id',
                $organization->id
            );
        }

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
