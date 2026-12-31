<?php

namespace App\Services;

use App\Models\ActivityLog;
use Illuminate\Support\Facades\Auth;
use RuntimeException;

class ActivityLogger
{
    public function log(
        string $action,
        string $description,
        array $metadata = [],
        $subject = null
    ): ActivityLog {

        $request = request();
        $user = Auth::user();

        if (!$user) {
            throw new RuntimeException(
                'Cannot create an activity log without an authenticated user.'
            );
        }

        if (trim($action) === '' || trim($description) === '') {
            throw new RuntimeException(
                'Activity action and description are required.'
            );
        }

        // Login, logout and registration can be global activities.
        $globalActions = [
            'login',
            'logout',
            'registration',
        ];

        $organization = $request->attributes->get(
            'currentOrganization'
        );

        // If middleware did not provide an organization,
        // retrieve the selected organization and verify membership.
        if (!$organization) {

            $organizationId = $request->attributes->get(
                'currentOrganizationId'
            ) ?? $request->session()->get(
                'current_organization_id'
            );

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
        }

        // Verify organization membership if an organization exists.
        if ($organization) {

            $isMember = $user->organizations()
                ->where(
                    'organizations.id',
                    $organization->id
                )
                ->exists();

            if (!$isMember) {
                throw new RuntimeException(
                    'User does not belong to the selected organization.'
                );
            }

        } elseif (!in_array($action, $globalActions, true)) {

            // Organization-specific activities must have a valid organization.
            throw new RuntimeException(
                'No valid organization selected for activity logging.'
            );
        }

        // Create activity log.
        return ActivityLog::create([

            'organization_id' => $organization?->id,

            'user_id' => $user->id,

            'action' => $action,

            'description' => $description,

            'subject_type' => $subject
                ? get_class($subject)
                : null,

            'subject_id' => $subject?->getKey(),

            'ip_address' => $request->ip(),

            'user_agent' => $request->userAgent(),

            'metadata' => $metadata,

        ]);
    }
}
