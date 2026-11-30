<?php

use App\Http\Controllers\Admin\CommissionController;
use App\Http\Controllers\Admin\ConfigHistoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ReviewModerationController;
use App\Http\Controllers\Admin\ServiceController;
use App\Http\Controllers\Admin\TransactionReportController;
use App\Http\Controllers\Admin\UserManagementController;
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

    // PBI 4: Nonaktif akun dan moderasi ulasan.
    Route::get('pengguna', [UserManagementController::class, 'index'])->name('users.index');
    Route::patch('pengguna/{user}/nonaktifkan', [UserManagementController::class, 'deactivate'])
        ->whereNumber('user')->name('users.deactivate');
    Route::patch('pengguna/{user}/aktifkan', [UserManagementController::class, 'activate'])
        ->whereNumber('user')->name('users.activate');

    Route::get('ulasan', [ReviewModerationController::class, 'index'])->name('reviews.index');
    Route::patch('ulasan/{review}/sembunyikan', [ReviewModerationController::class, 'hide'])
        ->whereNumber('review')->name('reviews.hide');
    Route::patch('ulasan/{review}/tampilkan', [ReviewModerationController::class, 'show'])
        ->whereNumber('review')->name('reviews.show');
});
