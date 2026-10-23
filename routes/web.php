<?php

use App\Http\Controllers\Admin\TherapistVerificationController;
use Illuminate\Support\Facades\Route;

// Rute Landing Page Utama
Route::get('/', function () {
    return view('welcome');
});
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/therapists/verification', [TherapistVerificationController::class, 'index'])->name('therapists.verification');
    Route::get('/therapists/{id}/verification', [TherapistVerificationController::class, 'show'])->name('therapists.show');
    Route::patch('/therapists/{id}/approve', [TherapistVerificationController::class, 'approve'])->name('therapists.approve');
    Route::patch('/therapists/{id}/reject', [TherapistVerificationController::class, 'reject'])->name('therapists.reject');
});