<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\MealController;

Route::get('/', function () {
    return response(view('welcome')->render());
});

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::post('/logout', [AuthController::class, 'logout']);

Route::get('/admin/users', [AuthController::class, 'adminUsers'])->middleware('auth');
Route::patch('/admin/users/{user}', [AuthController::class, 'updateUserStatus'])->middleware('auth');

Route::delete('/admin/users/{user}', [AuthController::class, 'deleteUser'])->middleware('auth');
Route::get('/debug-view', function () {
    $html = view('welcome')->render();

    return response()->json([
        'length' => strlen($html),
        'preview' => substr($html, 0, 100),
    ]);
});
Route::get('/me', [AuthController::class, 'currentUser'])->middleware('auth');
Route::middleware('auth')->group(function () {
    Route::get('/reservations', [ReservationController::class, 'index']);
    Route::post('/reservations', [ReservationController::class, 'store']);
    Route::patch('/reservations/{reservation}/status', [ReservationController::class, 'updateStatus']);
    Route::patch('/reservations/{reservation}/cancel', [ReservationController::class, 'cancel']);

    Route::get('/meals', [MealController::class, 'index']);
    Route::delete('/meals/{meal}', [MealController::class, 'destroy']);
});
