<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\TherapistVerificationController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\Customer\MyOrderController;
use App\Http\Controllers\Customer\OrderBookingController;
use App\Http\Controllers\Customer\OrderCancellationController; // PBI 14
use App\Http\Controllers\Customer\OrderDownPaymentController; // PBI 12
use App\Http\Controllers\Customer\OrderNoShowController as CustomerOrderNoShowController; // PBI 17
use App\Http\Controllers\Customer\OrderRescheduleController; // PBI 15
use App\Http\Controllers\Customer\OrderSessionController as CustomerOrderSessionController; // PBI 23 & 24
use App\Http\Controllers\Customer\OrderSettlementController; // PBI 26
use App\Http\Controllers\Customer\ReviewController; // PBI 30
use App\Http\Controllers\NotificationOpenController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Therapist\EarningsController;
use App\Http\Controllers\Therapist\NotificationController; // PBI 23 & 24
use App\Http\Controllers\Therapist\OrderController; // PBI 18
use App\Http\Controllers\Therapist\OrderNoShowController as TherapistOrderNoShowController;
use App\Http\Controllers\Therapist\OrderSessionController as TherapistOrderSessionController; // PBI 31
use App\Http\Controllers\Therapist\PricingController;
use App\Http\Controllers\Therapist\ReviewController as TherapistReviewController;
use App\Http\Controllers\Therapist\ServiceAreaController;
use App\Http\Controllers\Therapist\TherapistScheduleController;
use App\Http\Controllers\Therapist\TimeSlotController; // PBI 28
use App\Http\Controllers\Therapist\VerificationStatusController; // PBI 27
use App\Http\Controllers\Therapist\WithdrawalController; // PPLKELC-53
use App\Http\Controllers\TherapistAvailabilityController;
use App\Http\Controllers\TherapistProfileController;
use App\Http\Controllers\TherapistSearchController;
use App\Http\Controllers\Webhook\MidtransWebhookController;
use App\Http\Middleware\EnsureTherapistApproved;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - PijatNetra Application
|--------------------------------------------------------------------------
*/

// Landing Page
Route::get('/', function () {
    return view('welcome');
})->name('home');

// Panduan UI: contoh komponen standar di public/css/app.css (tidak tersedia di production)
if (! app()->isProduction()) {
    Route::view('/panduan-ui', 'ui-kit')->name('ui-kit');
}

// ==========================================
// PBI 1: Autentikasi Pengguna & Pengelolaan Profil (Rizky Saputra)
// ==========================================

// Rute untuk Tamu (Guest Routes)
Route::middleware('guest')->group(function () {
    // Registrasi
    Route::get('/register', [RegisterController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [RegisterController::class, 'register']);

    // Masuk (Login)
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);

    // Lupa & Reset Kata Sandi
    Route::get('/forgot-password', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'sendResetLinkEmail'])->name('password.email');
    Route::get('/reset-password/{token}', [ResetPasswordController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [ResetPasswordController::class, 'reset'])->name('password.update');
});

// Rute untuk Pengguna Terotentikasi (Authenticated Routes)
Route::middleware('auth')->group(function () {
    // Keluar (Logout)
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    // Manajemen Profil Pengguna
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
});

// ==========================================
// PBI 3: Verifikasi Berkas Terapis oleh Admin (Irfani Zahra)
// ==========================================
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/therapists/verification', [TherapistVerificationController::class, 'index'])->name('therapists.verification');
    Route::get('/therapists/{id}/verification', [TherapistVerificationController::class, 'show'])->name('therapists.show');
    Route::patch('/therapists/{id}/approve', [TherapistVerificationController::class, 'approve'])->name('therapists.approve');
    Route::patch('/therapists/{id}/reject', [TherapistVerificationController::class, 'reject'])->name('therapists.reject');
    Route::get('/therapists/documents/{document}/download', [TherapistVerificationController::class, 'download'])
        ->name('therapists.documents.download');
});

// ==========================================
// PBI 5: Dasbor Pemantauan Admin, Katalog Layanan & Komisi (Zahra Daniah)
// ==========================================
require __DIR__.'/admin.php';

// ==========================================
// PBI 6 & PBI 33-B: Pencarian & Filter Terapis Multifaktor (Aditya Wildan)
// ==========================================
Route::middleware('role:customer')->group(function () {
    Route::get('/terapis', [TherapistSearchController::class, 'index'])->name('therapists.search');
});

// ==========================================
// PBI 7 & PBI 9: Halaman Profil, Wilayah Layanan & Tarif Terapis (Rizaldy Ramadhan)
// ==========================================
Route::get('/terapis/{therapistProfile}', [TherapistProfileController::class, 'show'])
    ->whereNumber('therapistProfile')->name('therapists.show');

Route::middleware(['auth', 'role:therapist'])->get('/portal-terapis/status', VerificationStatusController::class)
    ->name('therapist.verification-status');

Route::middleware(['auth', 'role:therapist', EnsureTherapistApproved::class])->prefix('portal-terapis')->name('therapist.')->group(function () {
    Route::get('wilayah', [ServiceAreaController::class, 'edit'])->name('areas.edit');
    Route::put('wilayah', [ServiceAreaController::class, 'update'])->name('areas.update');

    Route::get('tarif', [PricingController::class, 'edit'])->name('pricing.edit');
    Route::put('tarif', [PricingController::class, 'update'])->name('pricing.update');

    // PBI 13: terapis menerima atau menolak pesanan masuk
    Route::get('pesanan', [OrderController::class, 'index'])->name('orders.index');
    Route::patch('pesanan/{order}/terima', [OrderController::class, 'accept'])
        ->whereNumber('order')->name('orders.accept');
    Route::patch('pesanan/{order}/tolak', [OrderController::class, 'reject'])
        ->whereNumber('order')->name('orders.reject');

    // PBI 20: terapis batal darurat
    Route::patch('pesanan/{order}/batal-darurat', [OrderController::class, 'emergencyCancel'])
        ->whereNumber('order')->name('orders.emergency-cancel');

    // PBI 19: terapis tiba di lokasi · PBI 22: notifikasi terapis
    Route::patch('pesanan/{order}/tiba', [OrderController::class, 'arrive'])
        ->whereNumber('order')->name('orders.arrive');
    Route::get('notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('notifikasi/tandai-dibaca', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

    // PBI 25: terapis menempelkan link bagikan perjalanan ojek online
    Route::patch('pesanan/{order}/lacak', [OrderController::class, 'saveTrackingUrl'])
        ->whereNumber('order')->name('orders.tracking');

    // PBI 31: terapis melihat ulasan
    Route::get('ulasan', [TherapistReviewController::class, 'index'])->name('reviews.index');
});

// ==========================================
// PBI 8 & PBI 33-C: Jam Kerja Mingguan, Slot Waktu & Audit Logging (Ikhwan Nur Hidayat)
// ==========================================
Route::middleware('role:admin')->group(function () {
    Route::get('admin/audit-log', [AuditLogController::class, 'index'])->name('admin.audit-log.index');
});

Route::middleware(['auth', 'role:therapist', EnsureTherapistApproved::class])->group(function () {
    Route::prefix('portal-terapis/jadwal')->name('terapis.jadwal.')->group(function () {
        Route::get('/', [TherapistScheduleController::class, 'index'])->name('index');
        Route::put('/', [TherapistScheduleController::class, 'update'])->name('update');
        Route::patch('slot/{slot}', [TimeSlotController::class, 'update'])->name('slot.update');
    });
});

// ==========================================
// PBI 10: Pencarian Terapis Berdasarkan Tanggal, Jam, Wilayah (Irfani Zahra)
// ==========================================
Route::middleware('role:customer')->get('/cari-terapis', [TherapistAvailabilityController::class, 'index'])
    ->name('therapists.availability');

// ==========================================
// PBI 14: Pembatalan Pesanan oleh Pelanggan, maks. H-2 (Irfani Zahra)
// ==========================================
Route::middleware(['auth', 'role:customer'])->group(function () {
    Route::get('/pesanan-saya', [MyOrderController::class, 'index'])->name('orders.mine'); // PBI 19
    Route::post('/pesanan/{order}/batal', [OrderCancellationController::class, 'store'])
        ->whereNumber('order')->name('orders.cancel');
});

// ==========================================
// PBI 12: Uang Muka / DP (Ayya Fitriana Nafik)
// ==========================================
Route::middleware(['auth', 'role:customer'])->group(function () {
    Route::get('/pesanan/{order}/dp', [OrderDownPaymentController::class, 'show'])
        ->whereNumber('order')->name('orders.down-payment.show');
    Route::post('/pesanan/{order}/dp', [OrderDownPaymentController::class, 'store'])
        ->whereNumber('order')->name('orders.down-payment.store');
});

// ==========================================
// PBI 26: Pelunasan & Pembagian Komisi (Zahra Daniah)
// ==========================================
Route::middleware(['auth', 'role:customer'])->group(function () {
    Route::get('/pesanan/{order}/pelunasan', [OrderSettlementController::class, 'show'])
        ->whereNumber('order')->name('orders.settlement.show');
    Route::post('/pesanan/{order}/pelunasan', [OrderSettlementController::class, 'store'])
        ->whereNumber('order')->name('orders.settlement.store');
});

// ==========================================
// PBI 11: Formulir Pemesanan + kunci slot (Rizaldy Ramadhan)
// ==========================================
Route::middleware(['auth', 'role:customer'])->group(function () {
    Route::get('/pesan/{timeSlot}', [OrderBookingController::class, 'create'])
        ->whereNumber('timeSlot')->name('orders.create');
    Route::post('/pesan', [OrderBookingController::class, 'store'])->name('orders.store');
    Route::get('/pesanan/{order}', [OrderBookingController::class, 'show'])
        ->whereNumber('order')->name('orders.show');
});

// ==========================================
// PBI 23 & PBI 24: Start Sesi & End Sesi (Muhammad Aditya Wildan)
// ==========================================
Route::middleware(['auth', 'role:therapist', EnsureTherapistApproved::class])->prefix('portal-terapis')->name('therapist.')->group(function () {
    Route::patch('pesanan/{order}/mulai', [TherapistOrderSessionController::class, 'start'])
        ->whereNumber('order')->name('orders.start');
    Route::patch('pesanan/{order}/selesai', [TherapistOrderSessionController::class, 'end'])
        ->whereNumber('order')->name('orders.end');
});

Route::middleware(['auth', 'role:customer'])->group(function () {
    Route::patch('/pesanan/{order}/konfirmasi-mulai', [CustomerOrderSessionController::class, 'confirmStart'])
        ->whereNumber('order')->name('orders.confirm-start');
    Route::patch('/pesanan/{order}/konfirmasi-selesai', [CustomerOrderSessionController::class, 'confirmEnd'])
        ->whereNumber('order')->name('orders.confirm-end');
});

// ==========================================
// PBI 17 & PBI 18: Pelanggan Tidak Ada di Lokasi + Kompensasi (Muhammad Aditya Wildan)
// ==========================================
Route::middleware(['auth', 'role:therapist', EnsureTherapistApproved::class])->prefix('portal-terapis')->name('therapist.')->group(function () {
    Route::patch('pesanan/{order}/pelanggan-tidak-ada', [TherapistOrderNoShowController::class, 'store'])
        ->whereNumber('order')->name('orders.no-show');
});

Route::middleware(['auth', 'role:customer'])->group(function () {
    Route::patch('/pesanan/{order}/saya-di-lokasi', [CustomerOrderNoShowController::class, 'dispute'])
        ->whereNumber('order')->name('orders.no-show-dispute');
});

// ==========================================
// PBI 30: Rating & Ulasan (Rizaldy Ramadhan)
// ==========================================
Route::middleware(['auth', 'role:customer'])->group(function () {
    Route::get('/pesanan/{order}/ulasan', [ReviewController::class, 'create'])
        ->whereNumber('order')->name('reviews.create');
    Route::post('/pesanan/{order}/ulasan', [ReviewController::class, 'store'])
        ->whereNumber('order')->name('reviews.store');
});

// ==========================================
// PBI 27 & PBI 28: Tarik Saldo & Riwayat Pendapatan (Zahra Daniah)
// ==========================================
Route::middleware(['auth', 'role:therapist', EnsureTherapistApproved::class])->prefix('portal-terapis')->name('therapist.')->group(function () {
    Route::get('pendapatan', [EarningsController::class, 'index'])->name('earnings.index');
    Route::get('tarik-saldo', [WithdrawalController::class, 'create'])->name('withdrawals.create');
    Route::post('tarik-saldo', [WithdrawalController::class, 'store'])->name('withdrawals.store');
});

// ==========================================
// PBI 15: Jadwal Ulang Pesanan, maks. H-2 (Irfani Zahra)
// ==========================================
Route::middleware(['auth', 'role:customer'])->group(function () {
    Route::get('/pesanan/{order}/jadwal-ulang', [OrderRescheduleController::class, 'create'])
        ->whereNumber('order')->name('orders.reschedule.create');
    Route::post('/pesanan/{order}/jadwal-ulang', [OrderRescheduleController::class, 'store'])
        ->whereNumber('order')->name('orders.reschedule.store');
});

// R3: notifikasi pembayaran Midtrans (tanpa auth; diamankan signature)
Route::post('/webhook/midtrans', MidtransWebhookController::class)
    ->middleware('throttle:60,1')
    ->name('webhooks.midtrans');

// ==========================================
// PPLKELC-53: klik notifikasi, tandai terbaca lalu buka halaman terkait
// ==========================================
Route::middleware('auth')->get('/notifikasi/{notification}/buka', NotificationOpenController::class)
    ->whereUuid('notification')->name('notifications.open');
