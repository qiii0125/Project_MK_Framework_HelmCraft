<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\MonitoringController;
use App\Http\Controllers\Api\PesananApiController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:10,1')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
});

Route::get('/pesanan', [PesananApiController::class, 'index']);
Route::get('/pesanan/{id}', [PesananApiController::class, 'show'])->whereNumber('id');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::post('/pesanan', [PesananApiController::class, 'store']);
    Route::put('/pesanan/{id}', [PesananApiController::class, 'update'])->whereNumber('id');
    Route::delete('/pesanan/{id}', [PesananApiController::class, 'destroy'])->whereNumber('id');

    // Restrict destructive log clearing to authenticated callers.
    Route::delete('/monitoring/logs', [MonitoringController::class, 'clear']);
});

Route::get('/monitoring/metrics', [MonitoringController::class, 'metrics']);
Route::get('/monitoring/logs', [MonitoringController::class, 'logs']);
