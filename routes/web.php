<?php

use App\Http\Controllers\TherapistProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/terapis/{therapistProfile}', [TherapistProfileController::class, 'show'])
    ->whereNumber('therapistProfile')->name('therapists.show');
