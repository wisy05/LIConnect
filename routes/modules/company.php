<?php

use App\Http\Controllers\Company\ApplicationController;
use App\Http\Controllers\Company\DashboardController;
use App\Http\Controllers\Company\PlacementController;
use App\Http\Controllers\Company\PositionController;
use App\Http\Controllers\Company\ProfileController;
use App\Http\Controllers\Company\TransferRequestController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| 03 · Company Module
|--------------------------------------------------------------------------
|
| Loaded with the "company." name prefix and "/company" URL prefix.
| Protected by ->middleware(['auth', 'role:...']) in routes/web.php.
|
*/

// Scope A · Company Dashboard & Profile Management
Route::get('/', DashboardController::class)->name('dashboard');
Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');

// Scope B · Internship Position Management
Route::resource('positions', PositionController::class)->except(['show', 'destroy']);

// Scope C · Application Review & Decision
Route::get('applications', [ApplicationController::class, 'index'])->name('applications.index');
Route::get('applications/{application}', [ApplicationController::class, 'show'])->name('applications.show');
Route::post('applications/{application}/decision', [ApplicationController::class, 'decide'])->name('applications.decide');

// Scope D · Placement Confirmation & Transfer Requests
Route::get('placements', [PlacementController::class, 'index'])->name('placements.index');
Route::post('placements/{application}/confirm', [PlacementController::class, 'confirm'])->name('placements.confirm');
Route::get('transfers', [TransferRequestController::class, 'index'])->name('transfers.index');
Route::post('transfers/{changeRequest}/decision', [TransferRequestController::class, 'decide'])->name('transfers.decide');
