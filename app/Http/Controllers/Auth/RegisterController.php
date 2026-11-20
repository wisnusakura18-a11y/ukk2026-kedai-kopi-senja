<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function create(): View
    {
        return view('auth.register', ['role' => 'kasir']);
    }

    public function createManager(): View
    {
        return view('auth.register', ['role' => 'manager']);
    }

    public function register(Request $request): RedirectResponse
    {
        return $this->createAccount($request, 'kasir');
    }

    public function registerManager(Request $request): RedirectResponse
    {
        return $this->createAccount($request, 'manager');
    }

    private function createAccount(Request $request, string $role): RedirectResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $user = User::create([
            'username' => $validated['username'],
            'email' => $validated['email'],
            'role' => $role,
            'password' => Hash::make($validated['password']),
        ]);

        Auth::login($user);

        return $role === 'manager'
            ? redirect('/manager')
            : redirect()->route('kasir.dashboard');
    }
}
