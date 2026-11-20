<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class KasirAccountController extends Controller
{
    public function editPassword(): View
    {
        return view('kasir.password');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.required' => 'Password saat ini wajib diisi.',
            'current_password.current_password' => 'Password saat ini tidak sesuai.',
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        Auth::user()->update([
            'password' => Hash::make($request->string('password')->toString()),
        ]);

        return back()->with('success', 'Password akun kasir berhasil diperbarui.');
    }

    public function resetCustomerPasswords(): View
    {
        $customers = Customer::query()->latest()->get();

        return view('kasir.reset_password', compact('customers'));
    }

    public function resetCustomerPassword(Request $request, int $id): RedirectResponse
    {
        $request->validate([
            'new_password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'new_password.min' => 'Password sementara minimal harus 8 karakter.',
            'new_password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $customer = Customer::findOrFail($id);
        $customer->update([
            'password' => Hash::make($request->string('new_password')->toString()),
            'must_change_password' => true,
        ]);

        return back()->with(
            'success',
            "Password sementara untuk {$customer->name} ({$customer->phone}) berhasil diatur. "
                .'Pelanggan wajib menggantinya saat login berikutnya.',
        );
    }
}
