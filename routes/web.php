<?php

use App\Http\Controllers\AssetController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KeywordController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/', DashboardController::class)->name('dashboard');
    Route::get('/kalender', CalendarController::class)->name('calendar');
    Route::get('/tugas-saya', [DashboardController::class, 'myTasks'])->name('tasks.mine');
    Route::get('/laporan', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/laporan/export', [ReportController::class, 'export'])->name('reports.export');
    Route::middleware('role:admin,leader')->get('/audit-log', [ReportController::class, 'audit'])->name('audit.index');

    Route::post('/items/{item}/status', [ScheduleController::class, 'updateStatus'])->name('items.status');
    Route::post('/items/{item}/assets', [AssetController::class, 'store'])->name('assets.store');
    Route::delete('/assets/{asset}', [AssetController::class, 'destroy'])->name('assets.destroy');

    Route::middleware('role:admin,leader')->group(function () {
        Route::get('/pengguna', [UserController::class, 'index'])->name('users.index');
        Route::post('/pengguna', [UserController::class, 'store'])->name('users.store');
        Route::put('/pengguna/{user}', [UserController::class, 'update'])->name('users.update');
    });

    Route::get('/keyword', [KeywordController::class, 'index'])->name('keywords.index');
    Route::post('/keyword', [KeywordController::class, 'store'])->name('keywords.store');
    Route::delete('/keyword/{keyword}', [KeywordController::class, 'destroy'])->name('keywords.destroy');
    Route::post('/keyword/generate-prompt', [KeywordController::class, 'generatePrompt'])->name('keywords.prompt');

    // {type} routes are gated by contentType: the role must own that content stream.
    Route::prefix('{type}')
        ->whereIn('type', ['artikel', 'iklan', 'video'])
        ->middleware('contentType')
        ->name('schedule.')
        ->group(function () {
            Route::get('/', [ScheduleController::class, 'index'])->name('index');
            Route::get('/tambah', [ScheduleController::class, 'create'])->name('create');
            Route::post('/', [ScheduleController::class, 'store'])->name('store');
            Route::get('/{item}/edit', [ScheduleController::class, 'edit'])->name('edit');
            Route::put('/{item}', [ScheduleController::class, 'update'])->name('update');
            Route::delete('/{item}', [ScheduleController::class, 'destroy'])->name('destroy');
        });
});
