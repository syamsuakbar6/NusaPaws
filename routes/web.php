<?php

use App\Http\Controllers\AccountSettingsController;
use App\Http\Controllers\Auth\AccountRecoveryController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');

    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->name('register.store');

    Route::get('/forgot-password', [PasswordResetController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'store'])->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->name('password.update');

    Route::get('/forgot-email', [AccountRecoveryController::class, 'create'])->name('password.forgot-email');
    Route::post('/forgot-email', [AccountRecoveryController::class, 'store'])->name('password.forgot-email.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/akun', [AccountSettingsController::class, 'edit'])->name('account.settings');
    Route::put('/akun/profil', [AccountSettingsController::class, 'updateProfile'])->name('account.profile.update');
    Route::put('/akun/password', [AccountSettingsController::class, 'updatePassword'])->name('account.password.update');
    Route::put('/akun/email', [AccountSettingsController::class, 'updateEmail'])->name('account.email.update');

    Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function (): void {
        Route::view('/', 'admin.dashboard')->name('dashboard');
    });
});
