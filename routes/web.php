<?php

use App\Http\Controllers\AccessSettingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FinancialTransactionController;
use App\Http\Controllers\HarvestController;
use App\Http\Controllers\HarvestSaleController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\MasterController;
use App\Http\Controllers\OperatingExpenseController;
use App\Http\Controllers\SalePaymentController;
use App\Http\Controllers\TransactionCategoryController;
use App\Http\Controllers\UserSettingController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));

Route::get('/login', [LoginController::class, 'create'])->name('login');
Route::post('/login', [LoginController::class, 'store'])->name('login.store');

Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

Route::prefix('admin')->middleware(['auth', 'can:enter-application'])->group(function (): void {
    Route::get('/', [DashboardController::class, 'home'])->name('home');
    Route::get('/penjualan-panen/{sale}/invoice', [HarvestSaleController::class, 'invoice'])->name('harvest-sales.invoice');
    Route::patch('/penjualan-panen/{sale}/pengiriman', [HarvestSaleController::class, 'shipping'])->name('harvest-sales.shipping');
    Route::resource('penjualan-panen', HarvestSaleController::class)->parameters(['penjualan-panen' => 'sale'])->names('harvest-sales');
    Route::prefix('penjualan-panen/{sale}/pembayaran')->name('sale-payments.')->group(function (): void {
        Route::get('/tambah', [SalePaymentController::class, 'create'])->name('create');
        Route::post('/', [SalePaymentController::class, 'store'])->name('store');
        Route::get('/{payment}/edit', [SalePaymentController::class, 'edit'])->name('edit');
        Route::patch('/{payment}', [SalePaymentController::class, 'update'])->name('update');
        Route::delete('/{payment}', [SalePaymentController::class, 'destroy'])->name('destroy');
    });
    Route::get('/biaya-operasional/{expense}/lampiran', [OperatingExpenseController::class, 'attachment'])->name('operating-expenses.attachment');
    Route::resource('biaya-operasional', OperatingExpenseController::class)->parameters(['biaya-operasional' => 'expense'])->names('operating-expenses')->except('show');
    Route::get('/panen/{harvest}/lampiran', [HarvestController::class, 'attachment'])->name('harvests.attachment');
    Route::resource('panen', HarvestController::class)->parameters(['panen' => 'harvest'])->names('harvests')->except('show');
    Route::prefix('keuangan')->name('finance.')->group(function (): void {
        Route::get('/transaksi/{transaction}/lampiran', [FinancialTransactionController::class, 'attachment'])->name('transactions.attachment');
        Route::resource('kategori', TransactionCategoryController::class)->parameters(['kategori' => 'category'])->names('categories')->except('show');
        Route::resource('transaksi', FinancialTransactionController::class)->parameters(['transaksi' => 'transaction'])->names('transactions')->except('show');
    });
    Route::prefix('pengaturan')->name('settings.')->group(function (): void {
        Route::resource('pengguna', UserSettingController::class)->parameters(['pengguna' => 'user'])->names('users')->except('show');
        Route::get('/hak-akses', [AccessSettingController::class, 'index'])->name('access.index');
        Route::put('/hak-akses/{user}', [AccessSettingController::class, 'update'])->name('access.update');
    });
    Route::post('/dashboard/bagi-hasil/{worker}/konfirmasi', [DashboardController::class, 'confirmPayout'])->whereNumber('worker')->name('dashboard.payouts.confirm');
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
            Route::delete('/{record}', [MasterController::class, 'destroy'])->whereNumber('record')->name('destroy');
        });
});
