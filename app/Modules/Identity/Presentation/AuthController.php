<?php

namespace App\Modules\Identity\Presentation;

use App\Models\User;
use App\Modules\Identity\Domain\Role;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

final class AuthController
{
    public function register(Request $request): RedirectResponse
    {
        $this->normalizeUsername($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'username' => ['required', 'string', 'min:3', 'max:32', 'regex:/\A[a-z0-9._-]+\z/', 'unique:users,username'],
            'password' => ['required', 'string', 'min:6', 'max:128'],
        ]);

        try {
            User::create([...$data, 'role' => Role::Customer, 'is_active' => true]);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['username' => 'Username sudah digunakan.']);
        }

        return to_route('login')->with('success', 'Akun berhasil dibuat. Silakan masuk.');
    }

    public function login(Request $request): RedirectResponse
    {
        $this->normalizeUsername($request);
        $data = $request->validate([
            'username' => ['required', 'string', 'max:32'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt([...$data, 'is_active' => true])) {
            throw ValidationException::withMessages(['username' => 'Username atau password salah.']);
        }

        $request->session()->regenerate();

        return to_route($request->user()->role->home());
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('login');
    }

    private function normalizeUsername(Request $request): void
    {
        if (is_string($request->input('username'))) {
            $request->merge(['username' => strtolower(trim($request->input('username')))]);
        }
    }
}
