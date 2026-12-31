<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    /**
     * Get the currently selected organization.
     */
    private function getOrganization(Request $request)
    {
        $organization = $request->attributes->get('currentOrganization');

        if (!$organization) {
            abort(403, 'No organization selected.');
        }

        return $organization;
    }

    /**
     * Display organization activity logs.
     */
    public function index(Request $request)
    {
        // Get the authenticated user's selected organization.
        $organization = $this->getOrganization($request);

        // Validate search filters.
        $filters = $request->validate([
            'action' => ['nullable', 'string', 'max:100'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        // Always restrict activity logs to the current organization.
        $query = ActivityLog::with('user')
            ->where('organization_id', $organization->id);

        // Filter by activity type.
        if (!empty($filters['action'])) {
            $query->where('action', $filters['action']);
        }

        // Search description, action, user name, or email.
        if (!empty($filters['search'])) {

            $search = trim($filters['search']);

            $query->where(function ($q) use ($search) {

                $q->where('description', 'ilike', "%{$search}%")
                    ->orWhere('action', 'ilike', "%{$search}%")
                    ->orWhereHas('user', function ($userQuery) use ($search) {

                        $userQuery->where('name', 'ilike', "%{$search}%")
                            ->orWhere('email', 'ilike', "%{$search}%");

                    });

            });
        }

        // Fetch paginated activity logs.
        $activities = $query
            ->latest()
            ->paginate(15)
            ->withQueryString();

        // Get activity types belonging only to this organization.
        $actions = ActivityLog::where(
                'organization_id',
                $organization->id
            )
            ->select('action')
            ->distinct()
            ->orderBy('action')
            ->pluck('action');

        return view(
            'activity-logs.index',
            compact('activities', 'actions', 'organization')
        );
    }
}
