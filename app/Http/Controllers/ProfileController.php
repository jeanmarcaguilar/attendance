<?php

namespace App\Http\Controllers;

use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        $user = $request->user();
        $user->load('employee.department', 'employee.position');
        return view('profile.edit', compact('user'));
    }

    public function update(Request $request)
    {
        $user = $request->user();

        // Users without an employee record (e.g. CEO/Admin accounts) update their account name and avatar.
        if (!$user->employee) {
            $data = $request->validate([
                'name' => ['required', 'string', 'max:255'],
                'photo' => ['nullable', 'image', 'max:2048'],
            ]);

            if ($request->hasFile('photo')) {
                $old = $user->avatar_path;
                $data['avatar_path'] = $request->file('photo')->store('avatars', 'public');
                if ($old) {
                    Storage::disk('public')->delete($old);
                }
            }

            $user->update(collect($data)->only(['name', 'avatar_path'])->all());
            AuditService::log('profile.updated', $user);
            return back()->with('success', 'Profile updated.');
        }

        // Field names must match the inputs in profile/edit.blade.php
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:500'],
            'emergency_contact_name' => ['nullable', 'string', 'max:150'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:30'],
            'photo' => ['nullable', 'image', 'max:2048'],
        ]);

        $employeeData = collect($data)->except('photo')->all();

        // Only save middle_name if the employees table has that column
        if ($user->employee && !Schema::hasColumn($user->employee->getTable(), 'middle_name')) {
            unset($employeeData['middle_name']);
        }

        if ($request->hasFile('photo') && $user->employee) {
            $old = $user->employee->photo_path;
            $employeeData['photo_path'] = $request->file('photo')->store('photos', 'public');
            if ($old) {
                Storage::disk('public')->delete($old);
            }
        }

        if ($user->employee) {
            $user->employee->update($employeeData);
        }

        // Display name = first + middle (optional) + last, so no old middle name sticks around
        $fullName = collect([$data['first_name'], $data['middle_name'] ?? null, $data['last_name']])
            ->map(fn ($p) => trim((string) $p))->filter()->implode(' ');
        $user->update(['name' => $fullName]);

        AuditService::log('profile.updated', $user);
        return back()->with('success', 'Profile updated.');
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(10)->mixedCase()->numbers()],
        ]);

        $request->user()->update(['password' => Hash::make($data['password'])]);
        AuditService::log('password.changed', $request->user());
        return back()->with('success', 'Password changed.');
    }
}