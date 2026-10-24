<?php

use App\Http\Controllers\TherapistRegistrationController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/therapist/register', [TherapistRegistrationController::class, 'create'])
    ->name('therapist.register');

Route::post('/therapist/register', [TherapistRegistrationController::class, 'store'])
    ->name('therapist.register.store');
