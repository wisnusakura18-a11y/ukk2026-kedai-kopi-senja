<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;

class RegisterController extends Controller
{
    public function create()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'max:255', 'unique:users,name'],
            'email' => ['required', 'string', 'email', 'unique:users'],
            'password' => ['required', 'string', 'confirmed'],

        ], [
            'username.required' => 'username wajib diisi',
            'username.unique' => 'user sudah digunakan',
            'email.required' => 'email wajib diisi',
            'email.email' => 'email wajib menggunakan @',
            'email.unique' => 'email sudah terdaftar',
            'password.required' => 'password wajib diisi',
            'password.confirmed' => 'password tidak cocok',
        ]);

        $user = User::create([
            'username' => $validated['username'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);

        Auth::login($user);

        return redirect()->intended('/dashboard')->with('success', 'selamat datang di kedai kopi senja');
    }
}
