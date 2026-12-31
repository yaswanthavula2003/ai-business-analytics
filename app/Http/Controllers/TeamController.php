<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Throwable;

class TeamController extends Controller
{
    protected ActivityLogger $activityLogger;

    public function __construct(ActivityLogger $activityLogger)
    {
        $this->activityLogger = $activityLogger;
    }

    /**
     * Get the current organization.
     */
    private function organization(Request $request)
    {
        $organization = $request->attributes->get('currentOrganization');

        if (!$organization) {
            abort(403, 'No organization selected.');
        }

        return $organization;
    }

    /**
     * Safely record team activity.
     */
    private function logActivity(
        string $action,
        string $description,
        array $metadata = [],
        $subject = null
    ): void {
        try {
            $this->activityLogger->log(
                $action,
                $description,
                $metadata,
                $subject
            );
        } catch (Throwable $e) {
            report($e);
        }
    }

    /**
     * Check whether the current user is an organization admin.
     *
     * This is an additional safeguard. The routes should also
     * use the org.role:admin middleware.
     */
    private function ensureAdmin(Request $request, $organization): void
    {
        $membership = $organization->users()
            ->where('users.id', $request->user()->id)
            ->first();

        if (!$membership || $membership->pivot->role !== 'admin') {
            abort(403, 'Only organization administrators can manage team members.');
        }
    }

    /**
     * Check whether the organization has another administrator.
     */
    private function hasAnotherAdmin($organization, int $excludedUserId): bool
    {
        return $organization->users()
            ->wherePivot('role', 'admin')
            ->where('users.id', '<>', $excludedUserId)
            ->exists();
    }

    /**
     * Display organization team members.
     */
    public function index(Request $request)
    {
        $organization = $this->organization($request);

        $this->ensureAdmin($request, $organization);

        $members = $organization->users()
            ->orderBy('users.name')
            ->paginate(10);

        $availableUsers = User::whereNotIn(
            'id',
            $organization->users()->select('users.id')
        )
            ->orderBy('name')
            ->get();

        return view('team.index', compact(
            'organization',
            'members',
            'availableUsers'
        ));
    }

    /**
     * Add a team member.
     */
    public function store(Request $request)
    {
        $organization = $this->organization($request);

        $this->ensureAdmin($request, $organization);

        $validated = $request->validate([
            'user_id' => [
                'required',
                'integer',
                'min:1',
                Rule::exists('users', 'id'),
            ],

            'role' => [
                'required',
                Rule::in(['admin', 'manager', 'analyst']),
            ],
        ]);

        $member = User::findOrFail($validated['user_id']);

        // Prevent duplicate organization membership.
        if (
            $organization->users()
                ->where('users.id', $member->id)
                ->exists()
        ) {
            return back()->withErrors([
                'user_id' => 'This user is already a team member.'
            ]);
        }

        // Add membership.
        $organization->users()->attach($member->id, [
            'role' => $validated['role']
        ]);

        // Log activity.
        $this->logActivity(
            'team_member_added',
            'A new team member was added to the organization.',
            [
                'member_id' => $member->id,
                'member_name' => $member->name,
                'member_email' => $member->email,
                'assigned_role' => $validated['role'],
            ],
            $member
        );

        return back()->with(
            'success',
            'Team member added successfully.'
        );
    }

    /**
     * Update team member role.
     */
    public function updateRole(Request $request, User $user)
    {
        $organization = $this->organization($request);

        $this->ensureAdmin($request, $organization);

        $validated = $request->validate([
            'role' => [
                'required',
                Rule::in(['admin', 'manager', 'analyst']),
            ],
        ]);

        // Verify that the user belongs to this organization.
        $member = $organization->users()
            ->where('users.id', $user->id)
            ->first();

        if (!$member) {
            abort(404, 'Team member not found.');
        }

        // Prevent changing your own role.
        if ($request->user()->id === $user->id) {
            return back()->withErrors([
                'role' => 'You cannot change your own organization role.'
            ]);
        }

        $oldRole = $member->pivot->role;

        $newRole = $validated['role'];

        // Protect the last administrator.
        if (
            $oldRole === 'admin' &&
            $newRole !== 'admin' &&
            !$this->hasAnotherAdmin($organization, $user->id)
        ) {
            return back()->withErrors([
                'role' => 'You cannot remove the role of the last organization administrator.'
            ]);
        }

        // Update membership role.
        $organization->users()->updateExistingPivot(
            $user->id,
            ['role' => $newRole]
        );

        // Log activity.
        $this->logActivity(
            'team_member_role_updated',
            'A team member organization role was updated.',
            [
                'member_id' => $user->id,
                'member_name' => $user->name,
                'old_role' => $oldRole,
                'new_role' => $newRole,
            ],
            $user
        );

        return back()->with(
            'success',
            'Member role updated.'
        );
    }

    /**
     * Remove team member.
     */
    public function destroy(Request $request, User $user)
    {
        $organization = $this->organization($request);

        $this->ensureAdmin($request, $organization);

        // Prevent removing yourself.
        if ($request->user()->id === $user->id) {
            return back()->withErrors([
                'user_id' => 'You cannot remove yourself.'
            ]);
        }

        // Verify organization membership.
        $member = $organization->users()
            ->where('users.id', $user->id)
            ->first();

        if (!$member) {
            abort(404, 'Team member not found.');
        }

        // Protect the last administrator.
        if (
            $member->pivot->role === 'admin' &&
            !$this->hasAnotherAdmin($organization, $user->id)
        ) {
            return back()->withErrors([
                'user_id' => 'You cannot remove the last organization administrator.'
            ]);
        }

        $memberName = $member->name;
        $memberEmail = $member->email;

        // Remove organization membership.
        $organization->users()->detach($user->id);

        // Log activity.
        $this->logActivity(
            'team_member_removed',
            'A team member was removed from the organization.',
            [
                'member_id' => $user->id,
                'member_name' => $memberName,
                'member_email' => $memberEmail,
            ],
            $user
        );

        return back()->with(
            'success',
            'Team member removed.'
        );
    }
}
