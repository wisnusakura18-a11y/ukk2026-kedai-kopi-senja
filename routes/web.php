<?php
use App\Http\Controllers\KasirController;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Models\User;

Route::get('/', function () {
    // Jika belum ada user yang login, arahkan ke halaman login
    if (!Auth::check()) {
        return redirect()->route('login');
    }

    // Gunakan ?-> (nullsafe) agar aman dari error "on null"
    if (Auth::user()?->role === 'manajer') {
        return redirect('/manajer');
    }

    return redirect()->route('kasir.dashboard');
});

Route::post('/logout', function (Request $request) {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();
    return redirect('/');
})->name('logout');

Route::get('/login', function () {
    return view('auth.login');
})->name('login');

Route::post('/login', function (Request $request) {
    $credentials = $request->validate([
        'email' => 'required|email',
        'password' => 'required',
    ]);

    if (Auth::attempt($credentials)) {
        $request->session()->regenerate();

        if (Auth::user()->role === 'manager') {
            return redirect('/manager');
        }

        return redirect()->route('kasir.dashboard');
    }

    return back()->withErrors(['email' => 'Email atau password salah.']);
})->name('login.post');

// Menampilkan form register
Route::get('/register', function () {
    return view('auth.register');
})->name('register');

// Memproses pendaftaran akun baru
Route::post('/register', function (Request $request) {
    $data = $request->validate([
        'username' => 'required|string|max:255',
        'email' => 'required|email|unique:users,email',
        'password' => 'required|min:6|confirmed',
    ]);

    $user = User::create([
        'username' => $data['username'],
        'email' => $data['email'],
        'password' => Hash::make($data['password']),
    ]);

    Auth::login($user);
    return redirect()->route('kasir.dashboard');
})->name('register.post');

Route::prefix('kasir')->name('kasir.')->group(function () {

    Route::get('/pesanan/{id}/struk', [KasirController::class, 'receipt'])->name('pesanan.struk');
});

Route::middleware(['auth'])->prefix('kasir')->name('kasir.')->group(function () {
    // Halaman Utama POS (Menu & Keranjang)
    Route::get('/dashboard', [KasirController::class, 'index'])->name('dashboard');
    Route::post('/pesanan', [KasirController::class, 'storeOrder'])->name('pesanan.store');

    // Kelola Daftar Pesanan (Ubah Status & Batalkan)
    Route::get('/pesanan', [KasirController::class, 'listOrders'])->name('pesanan');
    Route::patch('/pesanan/{id}/status', [KasirController::class, 'updateOrderStatus'])->name('pesanan.status');
    Route::patch('/pesanan/{id}/batal', [KasirController::class, 'cancelOrder'])->name('pesanan.batal');

    // Reset Password Pelanggan
    Route::get('/reset-password', [KasirController::class, 'resetPasswordView'])->name('reset-password');
    Route::put('/reset-password/{id}', [KasirController::class, 'resetCustomerPassword'])->name('reset-password.update');
});