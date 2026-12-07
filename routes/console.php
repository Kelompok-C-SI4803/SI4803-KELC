<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('slots:generate')->dailyAt('00:05');
Schedule::command('orders:remind')->dailyAt('07:00')->timezone('Asia/Jakarta');
Schedule::command('orders:expire-unpaid-dp')->everyFiveMinutes();

// PBI 24 AC2: konfirmasi otomatis selesai sesi bila pelanggan tidak merespons
Schedule::command('orders:auto-confirm-end')->everyFiveMinutes();

// PBI 17 AC2: kompensasi no-show otomatis bila pelanggan tidak membantah dalam batas waktu
Schedule::command('orders:settle-no-show')->everyFiveMinutes();
