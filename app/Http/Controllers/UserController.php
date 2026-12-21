<?php

namespace App\Http\Controllers;

use App\Actions\Fortify\CreateNewUser;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class UserController extends Controller
{
    public function index()
    {
        return Inertia::render('users/Index', [
            'users' => User::orderBy('name')->get(['id', 'name', 'email', 'role']),
        ]);
    }

    public function store(Request $request, CreateNewUser $buatUser)
    {
        $request->validate(['role' => ['required', 'in:admin,petugas']]);

        // sekaligus membuat "team" yang dibutuhkan dashboard
        $user = $buatUser->create($request->all());
        $user->forceFill(['role' => $request->role, 'email_verified_at' => now()])->save();

        return back();
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', Rule::unique('users')->ignore($user)],
            'role' => ['required', 'in:admin,petugas'],
            'password' => ['nullable', 'min:8', 'confirmed'],
        ]);

        // admin tidak boleh menurunkan perannya sendiri
        if ($user->is($request->user())) {
            $data['role'] = 'admin';
        }

        if (empty($data['password'])) {
            unset($data['password']);
        }

        $user->forceFill($data)->save();

        return back();
    }

    public function destroy(Request $request, User $user)
    {
        abort_if($user->is($request->user()), 403, 'Tidak bisa menghapus akun sendiri.');

        $user->delete();

        return back();
    }
}
