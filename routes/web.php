<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\KasirAccountController;
use App\Http\Controllers\KasirController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/login', [LoginController::class, 'create'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->name('login.post');
Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

Route::get('/register', [RegisterController::class, 'create'])->name('register');
Route::post('/register', [RegisterController::class, 'register'])->name('register.post');
Route::get('/register/manager', [RegisterController::class, 'createManager'])->name('register.manager');
Route::post('/register/manager', [RegisterController::class, 'registerManager'])->name('register.manager.post');

Route::middleware('auth')
    ->prefix('kasir')
    ->name('kasir.')
    ->group(function (): void {
        Route::controller(KasirController::class)->group(function (): void {
            Route::get('/dashboard', 'index')->name('dashboard');
            Route::get('/laporan', 'salesReport')->name('laporan');

            Route::get('/pesanan', 'listOrders')->name('pesanan');
            Route::post('/pesanan', 'storeOrder')->name('pesanan.store');
            Route::get('/pesanan/{id}/struk', 'receipt')->name('pesanan.struk');
            Route::patch('/pesanan/{id}/status', 'updateOrderStatus')->name('pesanan.status');
            Route::patch('/pesanan/{id}/batal', 'cancelOrder')->name('pesanan.batal');
        });

        Route::controller(KasirAccountController::class)->group(function (): void {
            Route::get('/reset-password', 'resetCustomerPasswords')->name('reset-password');
            Route::put('/reset-password/{id}', 'resetCustomerPassword')->name('reset-password.update');

            Route::get('/ganti-password', 'editPassword')->name('password.edit');
            Route::put('/ganti-password', 'updatePassword')->name('password.update');
        });
    });
