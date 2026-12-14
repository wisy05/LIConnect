<?php

use App\Http\Controllers\Auth\CompanyActivationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\StudentRegistrationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Shared · Authentication & Account Access
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'create'])->name('login');
    Route::post('login', [LoginController::class, 'store'])->name('login.store');

    Route::get('register', [StudentRegistrationController::class, 'create'])->name('register');
    Route::post('register', [StudentRegistrationController::class, 'store'])->name('register.store');

    // Opened from the signed invitation link the LI admin sends to company HR.
    Route::middleware('signed')->group(function () {
        Route::get('company/activate/{user}', [CompanyActivationController::class, 'create'])->name('company.activation');
        Route::post('company/activate/{user}', [CompanyActivationController::class, 'store'])->name('company.activation.store');
    });

    Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])->name('password.email');

    Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('reset-password', [NewPasswordController::class, 'store'])->name('password.store');
});

Route::post('logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');
