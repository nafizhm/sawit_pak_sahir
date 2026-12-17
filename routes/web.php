<?php

use App\Http\Controllers\AccessSettingController;
use App\Http\Controllers\BuyerPriceController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FarmStockController;
use App\Http\Controllers\FinancialTransactionController;
use App\Http\Controllers\HarvestController;
use App\Http\Controllers\HarvestSaleController;
use App\Http\Controllers\IntegratedHarvestController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\MasterController;
use App\Http\Controllers\OperatingExpenseController;
use App\Http\Controllers\PlantationAnalyticsController;
use App\Http\Controllers\PlantationReminderController;
use App\Http\Controllers\SalePaymentController;
use App\Http\Controllers\SalesRecapController;
use App\Http\Controllers\TransactionCategoryController;
use App\Http\Controllers\UserSettingController;
use App\Http\Controllers\WhatsAppController;
use App\Http\Controllers\WorkerDebtController;
use App\Http\Controllers\WorkerShareSlipController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));

Route::get('/login', [LoginController::class, 'create'])->name('login');
Route::post('/login', [LoginController::class, 'store'])->name('login.store');

Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

Route::prefix('admin')->middleware(['auth', 'can:enter-application'])->group(function (): void {
    Route::get('/', [DashboardController::class, 'home'])->name('home');
    Route::get('/analisa-kebun', [PlantationAnalyticsController::class, 'index'])->name('plantation-analytics.index');
    Route::get('/pengingat', [PlantationReminderController::class, 'index'])->name('plantation-reminders.index');
    Route::get('/bagi-hasil/{slip}/whatsapp', [WhatsAppController::class, 'slip'])->whereNumber('slip')->name('whatsapp.slip');
    Route::get('/log-pengangkut/{log}/whatsapp', [WhatsAppController::class, 'shipment'])->whereNumber('log')->name('whatsapp.shipment');
    Route::get('/penjualan-panen/{sale}/whatsapp', [WhatsAppController::class, 'transporter'])->whereNumber('sale')->name('whatsapp.transporter');
    Route::get('/transaksi-panen', [IntegratedHarvestController::class, 'create'])->name('integrated-harvests.create');
    Route::post('/transaksi-panen/simulasi', [IntegratedHarvestController::class, 'preview'])->name('integrated-harvests.preview');
    Route::post('/transaksi-panen', [IntegratedHarvestController::class, 'store'])->name('integrated-harvests.store');
    Route::get('/bagi-hasil', [WorkerShareSlipController::class, 'index'])->name('worker-shares.index');
    Route::get('/bagi-hasil/ekspor/{format}', [WorkerShareSlipController::class, 'export'])->whereIn('format', ['pdf', 'xlsx'])->name('worker-shares.export');
    Route::get('/bagi-hasil/{slip}', [WorkerShareSlipController::class, 'show'])->whereNumber('slip')->name('worker-shares.show');
    Route::get('/bagi-hasil/{slip}/cetak', [WorkerShareSlipController::class, 'print'])->whereNumber('slip')->name('worker-shares.print');
    Route::get('/bagi-hasil/{slip}/pdf', [WorkerShareSlipController::class, 'pdf'])->whereNumber('slip')->name('worker-shares.pdf');
    Route::get('/bagi-hasil/{slip}/nota', [WorkerShareSlipController::class, 'attachment'])->whereNumber('slip')->name('worker-shares.attachment');
    Route::post('/bagi-hasil/{slip}/pencairan', [WorkerShareSlipController::class, 'pay'])->whereNumber('slip')->name('worker-shares.pay');
    Route::post('/bagi-hasil/{slip}/batal', [WorkerShareSlipController::class, 'cancel'])->whereNumber('slip')->name('worker-shares.cancel');
    Route::post('/pencairan-slip/{payment}/batal', [WorkerShareSlipController::class, 'cancelPayment'])->whereNumber('payment')->name('worker-shares.cancel-payment');
    Route::post('/penjualan-panen/{sale}/simulasi-slip', [WorkerShareSlipController::class, 'preview'])->whereNumber('sale')->name('worker-shares.preview');
    Route::post('/penjualan-panen/{sale}/slip', [WorkerShareSlipController::class, 'issue'])->whereNumber('sale')->name('worker-shares.issue');
    Route::get('/harga-pembeli', [BuyerPriceController::class, 'index'])->name('buyer-prices.index');
    Route::post('/harga-pembeli', [BuyerPriceController::class, 'store'])->name('buyer-prices.store');
    Route::get('/stok-pupuk', [FarmStockController::class, 'index'])->name('farm-stock.index');
    Route::post('/stok-pupuk', [FarmStockController::class, 'store'])->name('farm-stock.store');
    Route::post('/stok-pupuk/{movement}/pembalik', [FarmStockController::class, 'reverse'])->whereNumber('movement')->name('farm-stock.reverse');
    Route::get('/utang-pekerja', [WorkerDebtController::class, 'index'])->name('worker-debts.index');
    Route::post('/utang-pekerja', [WorkerDebtController::class, 'store'])->name('worker-debts.store');
    Route::get('/utang-pekerja/{debt}/nota', [WorkerDebtController::class, 'attachment'])->whereNumber('debt')->name('worker-debts.attachment');
    Route::post('/utang-pekerja/{debt}/pembayaran', [WorkerDebtController::class, 'pay'])->whereNumber('debt')->name('worker-debts.pay');
    Route::post('/utang-pekerja/{debt}/batal', [WorkerDebtController::class, 'cancel'])->whereNumber('debt')->name('worker-debts.cancel');
    Route::post('/pembayaran-utang/{payment}/batal', [WorkerDebtController::class, 'cancelPayment'])->whereNumber('payment')->name('worker-debts.cancel-payment');
    Route::get('/log-pengangkut', [HarvestSaleController::class, 'shippingLog'])->name('harvest-sales.shipping-log');
    Route::get('/log-pengangkut/{log}/invoice', [HarvestSaleController::class, 'shippingInvoice'])->whereNumber('log')->name('harvest-sales.shipping-invoice');
    Route::get('/rekap-penjualan/ekspor/{format}', [SalesRecapController::class, 'export'])->whereIn('format', ['pdf', 'xlsx'])->name('sales-recap.export');
    Route::get('/rekap-penjualan', [SalesRecapController::class, 'index'])->name('sales-recap.index');
    Route::get('/penjualan-panen/{sale}/invoice', [HarvestSaleController::class, 'invoice'])->name('harvest-sales.invoice');
    Route::get('/penjualan-panen/{sale}/lampiran', [HarvestSaleController::class, 'attachment'])->name('harvest-sales.attachment');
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
