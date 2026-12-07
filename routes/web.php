<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\MasterController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));

Route::get('/login', [LoginController::class, 'create'])->name('login');
Route::post('/login', [LoginController::class, 'store'])->name('login.store');

Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

Route::prefix('admin')->middleware(['auth', 'can:manage-plantation'])->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::patch('/master/penugasan/{record}/akhiri', [MasterController::class, 'end'])
        ->whereNumber('record')->name('assignment.end');

    Route::prefix('master/{master}')->where(['master' => implode('|', array_keys(MasterController::LABELS))])
        ->name('master.')->group(function (): void {
            Route::get('/', [MasterController::class, 'index'])->name('index');
            Route::get('/tambah', [MasterController::class, 'create'])->name('create');
            Route::post('/', [MasterController::class, 'store'])->name('store');
            Route::get('/{record}', [MasterController::class, 'show'])->whereNumber('record')->name('show');
            Route::get('/{record}/edit', [MasterController::class, 'edit'])->whereNumber('record')->name('edit');
            Route::patch('/{record}', [MasterController::class, 'update'])->whereNumber('record')->name('update');
        });
});
