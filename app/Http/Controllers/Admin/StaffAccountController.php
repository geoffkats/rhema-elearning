<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class StaffAccountController extends Controller
{
    public function index(): View
    {
        return view('admin.staff.index', [
            'staffMembers' => User::query()->where('role', User::ROLE_STAFF)->orderBy('name')->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('admin.staff.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(12)->mixedCase()->numbers()],
        ]);

        $staffMember = new User;
        $staffMember->forceFill([
            'name' => $validated['name'],
            'email' => mb_strtolower($validated['email']),
            'password' => Hash::make($validated['password']),
            'role' => User::ROLE_STAFF,
            'status' => 'active',
        ])->save();

        return redirect()->route('admin.staff.index')->with('status', 'Staff login created for '.$staffMember->name.'.');
    }
}
