<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrganizationController extends Controller
{
    /**
     * Get the authenticated user.
     */
    private function authenticatedUser(Request $request)
    {
        $user = $request->user();

        if (!$user) {
            abort(401, 'Please log in first.');
        }

        return $user;
    }

    /**
     * Display organizations belonging to the logged-in user.
     */
    public function index(Request $request)
    {
        $user = $this->authenticatedUser($request);

        $organizations = $user->organizations()
            ->latest('organizations.created_at')
            ->get();

        return view('organizations.index', compact('organizations'));
    }

    /**
     * Display organization creation form.
     */
    public function create(Request $request)
    {
        $this->authenticatedUser($request);

        return view('organizations.create');
    }

    /**
     * Create an organization and attach the logged-in user as admin.
     */
    public function store(Request $request)
    {
        $user = $this->authenticatedUser($request);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'email' => [
                'nullable',
                'email',
                'max:255',
            ],

            'industry' => [
                'nullable',
                'string',
                'max:255',
            ],

            'phone' => [
                'nullable',
                'string',
                'max:20',
            ],
        ]);

        // Create organization and attach creator as admin.
        $organization = DB::transaction(function () use ($user, $validated) {

            $organization = Organization::create($validated);

            $user->organizations()->attach(
                $organization->id,
                [
                    'role' => 'admin',
                ]
            );

            return $organization;
        });

        // Automatically select the newly created organization.
        $request->session()->put(
            'current_organization_id',
            $organization->id
        );

        return redirect()
            ->route('dashboard')
            ->with(
                'success',
                'Organization created and selected successfully!'
            );
    }

    /**
     * Switch the currently selected organization.
     */
    public function switchOrganization(Request $request)
    {
        $user = $this->authenticatedUser($request);

        $validated = $request->validate([
            'organization_id' => [
                'required',
                'integer',
                'min:1',
            ],
        ]);

        // Only find organizations the logged-in user belongs to.
        $organization = $user->organizations()
            ->where(
                'organizations.id',
                $validated['organization_id']
            )
            ->first();

        if (!$organization) {
            abort(403, 'You do not belong to this organization.');
        }

        // Store the selected organization in the session.
        $request->session()->put(
            'current_organization_id',
            $organization->id
        );

        return redirect()
            ->route('dashboard')
            ->with(
                'success',
                'Organization switched successfully.'
            );
    }
}
