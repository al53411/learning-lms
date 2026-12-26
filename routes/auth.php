<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\ConfirmablePasswordController;
use App\Http\Controllers\Auth\EmailVerificationNotificationController;
use App\Http\Controllers\Auth\EmailVerificationPromptController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Auth\LembagaRegistrationController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\VerifyEmailController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('register', [RegisteredUserController::class, 'create'])
        ->name('register');

    Route::post('register', [RegisteredUserController::class, 'store']);

    // Pendaftaran Lembaga Baru (jika belum ditambahkan SuperAdmin)
    Route::get('daftar-lembaga', [LembagaRegistrationController::class, 'create'])
        ->name('lembaga.register');

    Route::post('daftar-lembaga', [LembagaRegistrationController::class, 'store'])
        ->name('lembaga.register.store');

    Route::get('login', [AuthenticatedSessionController::class, 'create'])
        ->name('login');

    Route::post('login', [AuthenticatedSessionController::class, 'store']);

    // Login menggunakan Email Google (Admin / KS / Proktor / Guru)
    Route::get('auth/google/redirect', [GoogleAuthController::class, 'redirect'])
        ->name('auth.google.redirect');

    Route::get('auth/google/callback', [GoogleAuthController::class, 'callback'])
        ->name('auth.google.callback');

    Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])
        ->name('password.request');

    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])
        ->name('password.email');

    // Verifikasi Kode OTP Reset Kata Sandi
    Route::get('verify-reset-code', [NewPasswordController::class, 'showCodeForm'])
        ->name('password.code.form');

    Route::post('verify-reset-code', [NewPasswordController::class, 'verifyCode'])
        ->name('password.code.verify');

    Route::post('resend-reset-code', [PasswordResetLinkController::class, 'resend'])
        ->name('password.code.resend');

    // Form & Proses Simpan Kata Sandi Baru (setelah kode terverifikasi)
    Route::get('reset-password-baru', [NewPasswordController::class, 'showNewPasswordForm'])
        ->name('password.new.form');

    Route::post('reset-password-baru', [NewPasswordController::class, 'storeNewPassword'])
        ->name('password.new.store');

    Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])
        ->name('password.reset');

    Route::post('reset-password', [NewPasswordController::class, 'store'])
        ->name('password.store');
});

Route::middleware('auth')->group(function () {
    Route::get('verify-email', EmailVerificationPromptController::class)
        ->name('verification.notice');

    Route::get('verify-email/{id}/{hash}', VerifyEmailController::class)
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');

    Route::post('email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('verification.send');

    Route::get('confirm-password', [ConfirmablePasswordController::class, 'show'])
        ->name('password.confirm');

    Route::post('confirm-password', [ConfirmablePasswordController::class, 'store']);

    Route::put('password', [PasswordController::class, 'update'])->name('password.update');

    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
        ->name('logout');
});
