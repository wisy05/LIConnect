<?php

use App\Http\Controllers\Lecturer\ChangeRequestController;
use App\Http\Controllers\Lecturer\ClaimController;
use App\Http\Controllers\Lecturer\DashboardController;
use App\Http\Controllers\Lecturer\LogbookController;
use App\Http\Controllers\Lecturer\ProfileController;
use App\Http\Controllers\Lecturer\ProgressReportController;
use App\Http\Controllers\Lecturer\StudentController;
use App\Http\Controllers\Lecturer\SupervisionStateController;
use App\Http\Controllers\Lecturer\VisitController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| 05 · Lecturer (Faculty Supervisor) Module
|--------------------------------------------------------------------------
|
| Loaded with the "lecturer." name prefix and "/lecturer" URL prefix.
| Protected by ->middleware(['auth', 'role:...']) in routes/web.php.
|
*/

Route::get('/', DashboardController::class)->name('dashboard');

// Profile
Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');
Route::put('profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

// Supervision state preferences (1st, 2nd and 3rd choice)
Route::get('supervision-state', [SupervisionStateController::class, 'edit'])->name('supervision-state.edit');
Route::put('supervision-state', [SupervisionStateController::class, 'update'])->name('supervision-state.update');

// Supervised students
Route::get('students', [StudentController::class, 'index'])->name('students.index');
Route::get('students/export', [StudentController::class, 'export'])->name('students.export');
Route::get('students/{student}', [StudentController::class, 'show'])->name('students.show');
Route::get('students/{student}/logbook', [LogbookController::class, 'index'])->whereNumber('student')->name('students.logbook');

// Progress report review
Route::get('reports', [ProgressReportController::class, 'index'])->name('reports.index');
Route::post('reports/{report}/review', [ProgressReportController::class, 'review'])->name('reports.review');

// Placement change requests (first approver)
Route::get('change-requests', [ChangeRequestController::class, 'index'])->name('change-requests.index');
Route::post('change-requests/{changeRequest}/decide', [ChangeRequestController::class, 'decide'])->name('change-requests.decide');

// Supervision visits
Route::get('visits', [VisitController::class, 'index'])->name('visits.index');
Route::post('visits', [VisitController::class, 'store'])->name('visits.store');
Route::post('visits/{visit}/complete', [VisitController::class, 'complete'])->whereNumber('visit')->name('visits.complete');

// Expense claims
Route::get('claims', [ClaimController::class, 'index'])->name('claims.index');
Route::get('claims/create', [ClaimController::class, 'create'])->name('claims.create');
Route::post('claims', [ClaimController::class, 'store'])->name('claims.store');
