<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\MfaSetupController;
use App\Http\Controllers\Auth\MfaVerifyController;
use App\Http\Controllers\Auth\OtpController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisteredUserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('register', [RegisteredUserController::class, 'store']);

    Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('login', [AuthenticatedSessionController::class, 'store']);

    Route::get('otp', [OtpController::class, 'show'])->name('otp.show');
    Route::post('otp', [OtpController::class, 'store'])->name('otp.verify');
    Route::post('otp/resend', [OtpController::class, 'resend'])->name('otp.resend');

    Route::get('forgot-password', [PasswordResetController::class, 'requestForm'])->name('password.request');
    Route::post('forgot-password', [PasswordResetController::class, 'sendLink'])->name('password.email');

    Route::get('reset-password', [PasswordResetController::class, 'resetForm'])->name('password.reset');
    Route::post('reset-password', [PasswordResetController::class, 'reset'])->name('password.store');
});

Route::middleware('auth')->group(function (): void {
    Route::get('mfa-setup', [MfaSetupController::class, 'show'])
        ->middleware('role:back_office,admin,super_admin')
        ->name('mfa.setup');

    Route::post('mfa-setup', [MfaSetupController::class, 'store'])
        ->middleware('role:back_office,admin,super_admin')
        ->name('mfa.setup.store');

    Route::get('mfa-verify', [MfaVerifyController::class, 'show'])
        ->middleware('role:back_office,admin,super_admin')
        ->name('mfa.verify');

    Route::post('mfa-verify', [MfaVerifyController::class, 'store'])
        ->middleware('role:back_office,admin,super_admin')
        ->name('mfa.verify.store');

    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});
