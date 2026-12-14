<?php

use App\Http\Controllers\Student\ApplicationController;
use App\Http\Controllers\Student\ApplicationLetterController;
use App\Http\Controllers\Student\CompanyController;
use App\Http\Controllers\Student\CompanyRequestController;
use App\Http\Controllers\Student\DashboardController;
use App\Http\Controllers\Student\DocumentController;
use App\Http\Controllers\Student\LogbookController;
use App\Http\Controllers\Student\PlacementChangeController;
use App\Http\Controllers\Student\ProfileController;
use App\Http\Controllers\Student\ProgressReportController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| 02 · Student Module
|--------------------------------------------------------------------------
|
| Loaded with the "student." name prefix and "/student" URL prefix.
| Protected by ->middleware(['auth', 'role:...']) in routes/web.php.
|
*/

// Scope A · Dashboard & Student Profile
Route::get('/', DashboardController::class)->name('dashboard');
Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');
Route::put('profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

// Scope B · Company Search & Internship Application
Route::get('companies', [CompanyController::class, 'index'])->name('companies.index');
Route::get('companies/request', [CompanyRequestController::class, 'create'])->name('companies.request.create');
Route::post('companies/request', [CompanyRequestController::class, 'store'])->name('companies.request.store');
Route::get('companies/{company}', [CompanyController::class, 'show'])->name('companies.show');
Route::post('companies/{company}/apply', [ApplicationController::class, 'store'])->name('applications.store');
Route::get('applications', [ApplicationController::class, 'index'])->name('applications.index');

// Scope C · Resume & Application Letter Management
Route::get('documents', [DocumentController::class, 'index'])->name('documents.index');
Route::post('documents', [DocumentController::class, 'store'])->name('documents.store');
Route::get('documents/letter', [ApplicationLetterController::class, 'create'])->name('documents.letter.create');
Route::post('documents/letter', [ApplicationLetterController::class, 'store'])->name('documents.letter.store');
Route::get('documents/letter/download', [ApplicationLetterController::class, 'download'])->name('documents.letter.download');
Route::get('documents/{document}', [DocumentController::class, 'show'])->whereNumber('document')->name('documents.show');
Route::get('documents/{document}/download', [DocumentController::class, 'download'])->whereNumber('document')->name('documents.download');
Route::delete('documents/{document}', [DocumentController::class, 'destroy'])->whereNumber('document')->name('documents.destroy');

// Scope D · Daily Logbook & Progress Report
Route::get('logbook', [LogbookController::class, 'index'])->name('logbook.index');
Route::get('logbook/export', [LogbookController::class, 'export'])->name('logbook.export');
Route::post('logbook', [LogbookController::class, 'store'])->name('logbook.store');
Route::get('reports', [ProgressReportController::class, 'index'])->name('reports.index');
Route::post('reports', [ProgressReportController::class, 'store'])->name('reports.store');

// Scope E · Placement Change Request
Route::get('placement-changes', [PlacementChangeController::class, 'index'])->name('placement-changes.index');
Route::get('placement-changes/create', [PlacementChangeController::class, 'create'])->name('placement-changes.create');
Route::post('placement-changes', [PlacementChangeController::class, 'store'])->name('placement-changes.store');
