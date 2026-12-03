<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\MealController;
use App\Http\Controllers\AdminSettingsController;
use App\Http\Middleware\EnsureApprovedProvider;
use App\Http\Middleware\EnforceConfiguredSessionTimeout;

Route::get('/', function () {
    return response(view('welcome')->render());
});

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::post('/logout', [AuthController::class, 'logout']);

Route::get('/admin/users', [AuthController::class, 'adminUsers'])->middleware(['auth', 'auth.session', EnforceConfiguredSessionTimeout::class]);
Route::patch('/admin/users/{user}', [AuthController::class, 'updateUserStatus'])->middleware(['auth', 'auth.session', EnforceConfiguredSessionTimeout::class]);
Route::patch('/admin/users/{user}/provider-authorization', [AuthController::class, 'updateProviderAuthorization'])->middleware(['auth', 'auth.session', EnforceConfiguredSessionTimeout::class]);

Route::delete('/admin/users/{user}', [AuthController::class, 'deleteUser'])->middleware(['auth', 'auth.session', EnforceConfiguredSessionTimeout::class]);
Route::get('/admin/settings', [AdminSettingsController::class, 'index'])->middleware(['auth', 'auth.session', EnforceConfiguredSessionTimeout::class]);
Route::put('/admin/settings', [AdminSettingsController::class, 'update'])->middleware(['auth', 'auth.session', EnforceConfiguredSessionTimeout::class]);
Route::post('/admin/settings/password', [AdminSettingsController::class, 'changePassword'])->middleware(['auth', 'auth.session', EnforceConfiguredSessionTimeout::class]);
Route::post('/admin/settings/backups', [AdminSettingsController::class, 'createBackup'])->middleware(['auth', 'auth.session', EnforceConfiguredSessionTimeout::class]);
Route::get('/admin/settings/backups', [AdminSettingsController::class, 'index'])->middleware(['auth', 'auth.session', EnforceConfiguredSessionTimeout::class]);
Route::get('/admin/settings/backups/{backup}/download', [AdminSettingsController::class, 'downloadBackup'])->middleware(['auth', 'auth.session', EnforceConfiguredSessionTimeout::class]);
Route::post('/admin/settings/backups/restore', [AdminSettingsController::class, 'restoreBackup'])->middleware(['auth', 'auth.session', EnforceConfiguredSessionTimeout::class]);
Route::get('/debug-view', function () {
    $html = view('welcome')->render();

    return response()->json([
        'length' => strlen($html),
        'preview' => substr($html, 0, 100),
    ]);
});
Route::get('/me', [AuthController::class, 'currentUser'])->middleware(['auth', 'auth.session', EnforceConfiguredSessionTimeout::class]);
Route::middleware(['auth', 'auth.session', EnforceConfiguredSessionTimeout::class])->group(function () {
    Route::get('/reservation-options', [AdminSettingsController::class, 'reservationOptions']);
    Route::get('/reservations', [ReservationController::class, 'index'])->middleware(EnsureApprovedProvider::class);
    Route::post('/reservations', [ReservationController::class, 'store']);
    Route::patch('/reservations/{reservation}/status', [ReservationController::class, 'updateStatus'])->middleware(EnsureApprovedProvider::class);
    Route::patch('/reservations/{reservation}/cancel', [ReservationController::class, 'cancel']);

    Route::get('/meals', [MealController::class, 'index'])->middleware(EnsureApprovedProvider::class);
    Route::post('/meals', [MealController::class, 'store'])->middleware(EnsureApprovedProvider::class);
    Route::delete('/meals/{meal}', [MealController::class, 'destroy'])->middleware(EnsureApprovedProvider::class);
});
