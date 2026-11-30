<?php

use App\Http\Controllers\Admin\CommissionController;
use App\Http\Controllers\Admin\ConfigHistoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ServiceController;
use App\Http\Controllers\Admin\TransactionReportController;
use Illuminate\Support\Facades\Route;

// PBI 5: Dasbor Admin, Katalog Layanan & Komisi.
Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::resource('services', ServiceController::class)->except(['show']);
    Route::get('komisi', [CommissionController::class, 'edit'])->name('commission.edit');
    Route::put('komisi', [CommissionController::class, 'update'])->name('commission.update');
    Route::get('riwayat', ConfigHistoryController::class)->name('history');

    // PBI 29: Laporan transaksi + ekspor CSV.
    Route::get('laporan-transaksi', [TransactionReportController::class, 'index'])->name('transactions.index');
    Route::get('laporan-transaksi/ekspor', [TransactionReportController::class, 'export'])->name('transactions.export');
});
