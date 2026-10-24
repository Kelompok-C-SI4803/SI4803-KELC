<?php

use App\Http\Controllers\TherapistSearchController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// PBI 6 + 33-B — Pencarian terapis, khusus peran pelanggan.
Route::middleware('role:customer')->group(function () {
    Route::get('/terapis', [TherapistSearchController::class, 'index'])->name('therapists.search');
});

// Route::get('/dev-login', function () {
//     Auth::login(App\Models\User::where('email', 'pelanggan@test.id')->firstOrFail());
//     return redirect()->route('therapists.search');
// });