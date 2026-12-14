<?php

use App\Http\Controllers\Api\MonitoringController;
use App\Http\Controllers\PesananController;
use App\Http\Controllers\WebAuthController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect('/helmcraft'));

Route::get('/login', [WebAuthController::class, 'showLogin'])->name('login');
Route::post('/login', [WebAuthController::class, 'login'])->middleware('throttle:10,1');
Route::post('/logout', [WebAuthController::class, 'logout'])->middleware('auth');

Route::middleware('auth')->group(function () {
    Route::get('/helmcraft/export', [PesananController::class, 'export'])->name('helmcraft.export');
    Route::patch('/helmcraft/{id}/status', [PesananController::class, 'updateStatus'])
        ->whereNumber('id')
        ->name('helmcraft.status');
    Route::resource('helmcraft', PesananController::class)->except(['show']);

    Route::delete('/monitoring/logs', [MonitoringController::class, 'clear'])->name('monitoring.clear');
});

Route::get('/monitoring', fn () => view('monitoring', [
    'storageDriver' => (string) config('database.default'),
    'isAdmin'       => auth()->check(),
]))->name('monitoring');
