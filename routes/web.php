<?php

use App\Http\Controllers\Therapist\PricingController;
use App\Http\Controllers\Therapist\ServiceAreaController;
use App\Http\Controllers\TherapistProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/terapis/{therapistProfile}', [TherapistProfileController::class, 'show'])
    ->whereNumber('therapistProfile')->name('therapists.show');

Route::middleware('auth')->prefix('portal-terapis')->name('therapist.')->group(function () {
    Route::get('wilayah', [ServiceAreaController::class, 'edit'])->name('areas.edit');
    Route::put('wilayah', [ServiceAreaController::class, 'update'])->name('areas.update');

    Route::get('tarif', [PricingController::class, 'edit'])->name('pricing.edit');
    Route::put('tarif', [PricingController::class, 'update'])->name('pricing.update');
});
