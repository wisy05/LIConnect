<?php

use App\Http\Controllers\Admin\ClaimController;
use App\Http\Controllers\Admin\ClaimPaymentController;
use App\Http\Controllers\Admin\CompanyController;
use App\Http\Controllers\Admin\CompanyRequestController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\FacultySupervisorController;
use App\Http\Controllers\Admin\InternController;
use App\Http\Controllers\Admin\PlacementChangeController;
use App\Http\Controllers\Admin\PlacementController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SupervisorAssignmentController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| 06 · LI Administrator Module
|--------------------------------------------------------------------------
|
| Loaded with the "admin." name prefix and "/admin" URL prefix.
| Protected by ->middleware(['auth', 'role:...']) in routes/web.php.
|
*/

Route::get('/', DashboardController::class)->name('dashboard');

// Dashboard lists: faculty supervisors and current-session interns
Route::get('supervisors', [FacultySupervisorController::class, 'index'])->name('supervisors.index');
Route::get('interns', [InternController::class, 'index'])->name('interns.index');

// User accounts
Route::get('users', [UserController::class, 'index'])->name('users.index');
Route::get('users/create', [UserController::class, 'create'])->name('users.create');
Route::post('users', [UserController::class, 'store'])->name('users.store');
Route::post('users/import', [UserController::class, 'import'])->name('users.import');
Route::get('users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
Route::put('users/{user}', [UserController::class, 'update'])->name('users.update');
Route::post('users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.reset-password');
Route::post('users/{user}/activate', [UserController::class, 'activate'])->name('users.activate');

// Companies & student company requests
Route::get('companies', [CompanyController::class, 'index'])->name('companies.index');
Route::get('companies/create', [CompanyController::class, 'create'])->name('companies.create');
Route::post('companies', [CompanyController::class, 'store'])->name('companies.store');
Route::get('company-requests/{companyRequest}', [CompanyRequestController::class, 'show'])->name('company-requests.show');
Route::post('company-requests/{companyRequest}/decide', [CompanyRequestController::class, 'decide'])->name('company-requests.decide');
Route::get('company-requests/{companyRequest}/document', [CompanyRequestController::class, 'document'])->name('company-requests.document');

// Faculty supervisor assignment
Route::get('assignments', [SupervisorAssignmentController::class, 'index'])->name('assignments.index');
Route::post('assignments', [SupervisorAssignmentController::class, 'store'])->name('assignments.store');
Route::post('assignments/auto', [SupervisorAssignmentController::class, 'auto'])->name('assignments.auto');
Route::put('assignments/lecturers/{lecturer}/zone', [SupervisorAssignmentController::class, 'zone'])->name('assignments.zone');

// Placement approvals
Route::get('placements', [PlacementController::class, 'index'])->name('placements.index');
Route::post('placements/approve', [PlacementController::class, 'approveMany'])->name('placements.approve-many');
Route::post('placements/{placement}/approve', [PlacementController::class, 'approve'])->name('placements.approve');
Route::post('placements/{placement}/reject', [PlacementController::class, 'reject'])->name('placements.reject');

// Placement change requests (after lecturer approval)
Route::get('placement-changes', [PlacementChangeController::class, 'index'])->name('placement-changes.index');
Route::post('placement-changes/{changeRequest}/decide', [PlacementChangeController::class, 'decide'])->name('placement-changes.decide');

// Expense claims & payment recording
Route::get('claims', [ClaimController::class, 'index'])->name('claims.index');
Route::post('claims/{claim}/decide', [ClaimController::class, 'decide'])->name('claims.decide');
Route::get('claims/{claim}/items/{item}/receipt', [ClaimController::class, 'receipt'])->whereNumber(['claim', 'item'])->name('claims.receipt');
Route::get('claims/payments', [ClaimPaymentController::class, 'index'])->name('claims.payments.index');
Route::post('claims/{claim}/payment', [ClaimPaymentController::class, 'store'])->name('claims.payments.store');

// Reports & statistics
Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
Route::get('reports/export', [ReportController::class, 'export'])->name('reports.export');
