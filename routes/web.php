<?php

use App\Http\Controllers\ScheduleSearchController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// ==========================================
// PBI 10: Pencarian & Filter Jadwal Terapis
// ==========================================
Route::get('/schedules/search', [ScheduleSearchController::class, 'index'])->name('schedules.search');