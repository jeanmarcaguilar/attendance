<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

/** CEO-only management of admin accounts. */
class AdminUserController extends Controller
{
    public function index()
    {
        $admins = User::role(['admin', 'ceo'])->with('roles')->latest()->paginate(15);
        return view('ceo.admins.index', compact('admins'));
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->isCeo(), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(10)->mixedCase()->numbers()],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'is_active' => true,
        ]);
        $user->assignRole('admin');

        AuditService::log('admin.created', $user);
        return back()->with('success', 'Admin account created.');
    }

    public function toggleActive(Request $request, User $user)
    {
        abort_unless($request->user()->isCeo(), 403);
        abort_if($user->hasRole('ceo'), 403, 'CEO accounts cannot be deactivated here.');
        abort_if($user->id === $request->user()->id, 422, 'You cannot deactivate your own account.');

        $user->update(['is_active' => !$user->is_active]);
        AuditService::log($user->is_active ? 'admin.activated' : 'admin.deactivated', $user);
        return back()->with('success', 'Account '.($user->is_active ? 'activated' : 'deactivated').'.');
    }

    public function resetPassword(Request $request, User $user)
    {
        abort_unless($request->user()->isCeo(), 403);
        abort_if($user->hasRole('ceo'), 403);

        $data = $request->validate(['password' => ['required', 'confirmed', Password::min(10)]]);
        $user->update(['password' => Hash::make($data['password'])]);
        AuditService::log('admin.password_reset', $user);
        return back()->with('success', 'Password reset for '.$user->name.'.');
    }
}
