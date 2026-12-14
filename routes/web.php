<?php

use App\Enums\UserRole;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NotificationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Public pages live here. Each module (auth + one portal per role) keeps its
| own route file under routes/modules so the modules stay independent.
| Every portal requires a signed-in, active account with the matching role.
|
*/

Route::get('/', HomeController::class)->name('home');

require __DIR__.'/modules/auth.php';

$portals = [
    'student' => UserRole::Student,
    'company' => UserRole::Company,
    'supervisor' => UserRole::CompanySupervisor,
    'lecturer' => UserRole::FacultySupervisor,
    'admin' => UserRole::Admin,
];

foreach ($portals as $portal => $role) {
    Route::prefix($portal)
        ->name("{$portal}.")
        ->middleware(['auth', "role:{$role->value}"])
        ->group(__DIR__."/modules/{$portal}.php");
}

Route::middleware('auth')->group(function (): void {
    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('notifications/{notification}', [NotificationController::class, 'show'])->whereNumber('notification')->name('notifications.show');
    Route::post('notifications/read', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
});
