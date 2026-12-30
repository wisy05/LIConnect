<?php

use App\Http\Controllers\Supervisor\DashboardController;
use App\Http\Controllers\Supervisor\EvaluationController;
use App\Http\Controllers\Supervisor\InternController;
use App\Http\Controllers\Supervisor\LogbookController;
use App\Http\Controllers\Supervisor\NotificationController;
use App\Http\Controllers\Supervisor\ProfileController;
use App\Http\Controllers\Supervisor\VisitController;
use Illuminate\Support\Facades\Route;


/*
|--------------------------------------------------------------------------
| 04 · Company Supervisor Module
|--------------------------------------------------------------------------
|
| Loaded with the "supervisor." name prefix and "/supervisor" URL prefix.
| Protected by ->middleware(['auth', 'role:...']) in routes/web.php.
|
*/

// Scope A · Profile Management
Route::get('/', DashboardController::class)->name('dashboard');
Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');
Route::put('profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

// Scope B · Intern Details Dashboard
Route::get('interns', [InternController::class, 'index'])->name('interns.index');
Route::get('interns/{intern}', [InternController::class, 'show'])->name('interns.show');

// Scope C & D · Digital Logbook Verification & Status Monitoring
Route::get('logbook', [LogbookController::class, 'index'])->name('logbook.index');
Route::post('logbook/verify', [LogbookController::class, 'verifyMany'])->name('logbook.verify-many');
Route::get('logbook/{entry}/attachment', [LogbookController::class, 'downloadAttachment'])->whereNumber('entry')->name('logbook.attachment');
Route::post('logbook/{entry}/verify', [LogbookController::class, 'verify'])->name('logbook.verify');

Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');

Route::post('notifications/read', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

Route::post('notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');

Route::get('visits', [VisitController::class, 'index'])->name('visits.index');
Route::post('visits/{visit}/respond', [VisitController::class, 'respond'])->whereNumber('visit')->name('visits.respond');

// Scope E · Intern Performance Evaluation
Route::get('evaluations', [EvaluationController::class, 'index'])->name('evaluations.index');
Route::get('evaluations/{intern}/create', [EvaluationController::class, 'create'])->name('evaluations.create');
Route::post('evaluations/{intern}', [EvaluationController::class, 'store'])->name('evaluations.store');
Route::get('evaluations/{intern}', [EvaluationController::class, 'show'])->name('evaluations.show');