<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CatalogController;
use App\Http\Controllers\Api\MemberController;
use App\Http\Controllers\Api\RegisterController;
use Illuminate\Support\Facades\Route;

Route::post('/register', RegisterController::class);
Route::post('/login', [AuthController::class, 'login']);

Route::get('/catalog', [CatalogController::class, 'index']);
Route::get('/catalog/{id}', [CatalogController::class, 'show']);

Route::middleware('auth:anggota')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::put('/me', [AuthController::class, 'updateProfile']);
    Route::put('/me/password', [AuthController::class, 'changePassword']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/dashboard', [MemberController::class, 'dashboard']);
    Route::get('/loans', [MemberController::class, 'loans']);
    Route::post('/loans/{id}/renew', [MemberController::class, 'renewLoan']);
    Route::get('/fines', [MemberController::class, 'fines']);
    Route::get('/reservations', [MemberController::class, 'reservations']);
    Route::post('/reservations', [MemberController::class, 'storeReservation']);
    Route::post('/reservations/{id}/cancel', [MemberController::class, 'cancelReservation']);
});
