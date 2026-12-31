<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminUserController extends Controller
{
    /**
     * Display all registered users.
     */
    public function index()
    {
        $users = User::latest()->paginate(10);

        return view('admin.users.index', compact('users'));
    }

    /**
     * Update a user's global application role.
     */
    public function updateRole(Request $request, User $user)
    {
        if ($user->id === Auth::id()) {
            return back()->with(
                'error',
                'You cannot change your own role.'
            );
        }

        $validated = $request->validate([
            'role' => ['required', 'in:admin,manager,analyst'],
        ]);

        // forceFill is used because role is not in User's fillable list.
        $user->forceFill([
            'role' => $validated['role'],
        ])->save();

        return back()->with(
            'success',
            'User role updated successfully.'
        );
    }

    /**
     * Delete a registered user.
     */
    public function destroy(User $user)
    {
        if ($user->id === Auth::id()) {
            return back()->with(
                'error',
                'You cannot delete your own account.'
            );
        }

        $user->delete();

        return back()->with(
            'success',
            'User deleted successfully.'
        );
    }
}
