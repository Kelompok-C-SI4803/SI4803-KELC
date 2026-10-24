<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Terapis\TherapistScheduleController;
use App\Http\Controllers\Terapis\TimeSlotController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware('auth')->group(function () {
    Route::get('admin/audit-log', [AuditLogController::class, 'index'])->name('admin.audit-log.index');

    Route::prefix('portal-terapis/jadwal')->name('terapis.jadwal.')->group(function () {
        Route::get('/', [TherapistScheduleController::class, 'index'])->name('index');
        Route::put('/', [TherapistScheduleController::class, 'update'])->name('update');
        Route::patch('slot/{slot}', [TimeSlotController::class, 'update'])->name('slot.update');
    });
});