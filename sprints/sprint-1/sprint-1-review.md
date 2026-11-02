# Tinjauan Sprint 1 (Sprint 1 Review) & Usulan Lingkup Sprint 2

> **Proyek:** PijatNetra — Sistem Informasi Manajemen dan Pemesanan Layanan Terapi Pijat Tunanetra  
> **Kelompok:** A-C (SI-48-03)  
> **Tanggal Tinjauan:** 30 Oktober 2026  
> **Status Integrasi:** PR #15 s.d. PR #23 di-merge ke `sprint-1-review`  
> **Hasil Pengujian Otomatis:** 92 tests, 265 assertions — 100% lolos

---

## 📌 1. Ringkasan

Seluruh PR Sprint 1 sudah terintegrasi di branch `sprint-1-review` dan seluruh test lolos. Namun hasil audit kode terhadap **Kriteria Penerimaan (AC)** dan **Definition of Done** di [`sprint-1.md`](sprint-1.md) menunjukkan:

1. **Sprint 1 belum DONE.** Beberapa AC belum terpenuhi walaupun checklist tugas teknisnya sudah dicentang `[x]`, termasuk satu celah keamanan kritis (lihat Bagian 2).
2. **Alur pemesanan (order) BUKAN lingkup Sprint 1.** Sprint Goal Sprint 1 adalah fondasi: autentikasi, registrasi & verifikasi terapis, pencarian, dan jadwal. Pemesanan, pelacakan pesanan, pembayaran/dompet, dan ulasan berada di epic *Pemesanan & Pesanan*, *Pembayaran & Pendapatan*, dan *Ulasan* pada Product Backlog (lihat komentar `PBI 11 - 24` di migrasi `orders`). Wajar bila produk belum menjadi MVP end-to-end — itu target Sprint 2, bukan kekurangan Sprint 1.

Karena itu tindak lanjut dibagi dua:

- **Bagian 2 — Sisa Pekerjaan Sprint 1 (Carry-over):** wajib diselesaikan dulu agar Sprint 1 benar-benar DONE.
- **Bagian 3 — Usulan Lingkup Sprint 2 (MVP End-to-End):** difinalisasi pada sesi Sprint 2 Planning.

---

## 🔴 2. Sisa Pekerjaan Sprint 1 (Carry-over) — Prioritas Utama

### 2.1 Temuan Kritis (Keamanan)

| Temuan | Lokasi | Dampak |
|:---|:---|:---|
| Rute verifikasi terapis **tanpa middleware apa pun** | `routes/web.php` grup `admin/therapists/*`, `Admin/TherapistVerificationController.php` | Siapa pun — termasuk tamu yang belum login — dapat melihat berkas dan menyetujui/menolak terapis. |

### 2.2 Rincian per Anggota

#### 1. 👤 Rizky Saputra Al Amir (102022430003) — PBI 1
* **Status:** AC 1–4 **SELESAI** (registrasi, login + rate limit, reset password, profil). Tautan "Daftar Akun" sudah ada di landing page.
* **Penyempurnaan (opsional, bukan AC):** Redirect pasca-login sesuai peran. Admin sudah ke `/admin`; terapis dan pelanggan saat ini masih ke `/profile`. Usulan: terapis → `/portal-terapis/jadwal`, pelanggan → `/terapis`.

#### 2. 👤 Ayya Fitriana Nafik (102022400216) — PBI 2 & PBI 33-A
* **Status:** Wizard registrasi dan upload ke disk privat (`storage/app/private/documents/`) sudah berjalan.
* **Belum terpenuhi:**
  1. **PBI 33-A AC2 — Enkripsi data sensitif:** kolom `nik` belum memakai cast `encrypted` (perlu ubah tipe kolom menjadi `text` karena hasil enkripsi lebih panjang dari 32 karakter).
  2. **PBI 33-A — Token integritas berkas:** belum ada hash (mis. SHA-256) yang disimpan saat upload untuk memverifikasi keutuhan file.
  3. **Rute unduh berkas yang aman** (bersama Irfani, lihat PBI 3 AC2): berkas di disk privat hanya boleh diakses lewat rute ber-`role:admin`, bukan URL publik.
  4. **PBI 2 AC4 — Status pending/rejected:** tampilkan halaman status "Menunggu Verifikasi Admin" bagi terapis `pending`, serta alasan penolakan bagi terapis `rejected`. Terapis yang belum `approved` tidak boleh memakai fitur operasional (jadwal/tarif/wilayah). *Catatan: pencarian & halaman profil publik sudah menyaring hanya terapis `approved`.*

#### 3. 👤 Irfani Zahra (102022400144) — PBI 3 & PBI 10
* **PBI 3 — belum terpenuhi:**
  1. 🔴 **Lindungi rute verifikasi** dengan `auth` + `role:admin`.
  2. **AC4 — Alasan penolakan:** aksi `reject` wajib memvalidasi dan menyimpan `rejection_reason` (kolomnya sudah ada di tabel `therapist_profiles`).
  3. **Aksi `approve`:** isi `verified_at` dan `verified_by`.
  4. **Log audit** untuk approve & reject (tugas teknis PBI 3 + PBI 33 AC3).
  5. **AC2 — Pratinjau berkas rusak:** tautan memakai `asset('storage/'.$doc->file_path)` padahal file disimpan di disk privat `local`, sehingga tidak bisa dibuka. Ganti dengan rute unduh aman (bersama Ayya).
  6. **DoD — Palet & layout:** view `admin/therapists/verification/*` masih memakai Tailwind CDN; samakan dengan layout admin.
* **PBI 10 — sebagian besar belum dibangun:** `ScheduleSearchController` saat ini hanya menyaring `therapist_schedules` berdasarkan hari, dan ikut menampilkan terapis yang belum disetujui.
  1. **AC1:** form input Tanggal, Jam, dan Wilayah (kecamatan).
  2. **AC2:** query hanya mengembalikan terapis `approved` yang wilayahnya mencakup area tersebut **dan** memiliki `time_slots` berstatus `available` pada tanggal/jam itu.
  3. **AC3:** bila kosong, tampilkan rekomendasi slot `available` terdekat.
  4. **DoD:** pindahkan `schedules/search.blade.php` ke `@extends('layouts.app')` tanpa Tailwind CDN.
  5. Tulis feature test untuk ketiga AC di atas.

#### 4. 👤 Zahra Daniah (102022400118) — PBI 5
* **Status:** AC 1–4 **SELESAI**. Kartu metrik dasbor **sudah** membaca tabel `orders` dan `transactions` riil — angkanya 0 hanya karena belum ada pesanan.
* **Penyempurnaan:** ganti middleware sementara `EnsureAdmin` di `routes/admin.php` dengan `role:admin` (sesuai komentar di `EnsureAdmin.php`, koordinasi dengan Aditya).

#### 5. 👤 Muhammad Aditya Wildan (102022400055) — PBI 6 & PBI 33-B
* **Status:** PBI 6 AC 1–4 **SELESAI** (filter nama/layanan/kecamatan/harga/rating, hanya `approved`).
* **PBI 33-B AC1 — belum konsisten:**
  1. Rute `portal-terapis/*` (wilayah, tarif, jadwal) hanya memakai `auth`; tambahkan `role:therapist`.
  2. Rute `admin/audit-log` hanya memakai `auth` + pengecekan di controller; pindahkan ke `role:admin`.
  3. Pastikan grup `admin/therapists/*` ikut terlindungi (bersama Irfani).
* **Penyempurnaan (keputusan produk):** buka `/terapis` untuk tamu (read-only) dan minta login hanya saat akan memesan.

#### 6. 👤 Ikhwan Nur Hidayat (102022400162) — PBI 8 & PBI 33-C
* **Status:** Jam kerja mingguan, generator slot (`TimeSlotGenerator`), toggle status slot, dan log perubahan jadwal sudah berjalan.
* **Belum terpenuhi / perlu dirapikan:**
  1. **PBI 33-C — Satu mekanisme audit:** saat ini ada dua helper (`App\Support\AuditTrail::record` dan `AuditLog::record`). Pilih satu dan seragamkan pemakaiannya.
  2. **PBI 33 AC3:** pastikan aksi approve/reject terapis tercatat di `audit_logs` (bersama Irfani).
  3. **PBI 8 AC2:** verifikasi generator memecah jam kerja menjadi slot 60 menit dengan jeda 15 menit, lengkap dengan test.

#### 7. 👤 Rizaldy Ramadhan (102022430064) — PBI 7 & PBI 9
* **Status:** PBI 9 AC 1–3 dan PBI 7 AC 1–3 **SELESAI**.
* **PBI 7 AC4 — belum terpenuhi:** tombol "Pesan Sekarang" (`resources/views/therapists/show.blade.php` baris 88) masih `href="#jadwal"` tanpa target. AC hanya meminta tombol **terhubung ke pemilihan slot jadwal** — cukup tampilkan daftar slot `available` terapis untuk beberapa hari ke depan pada bagian `id="jadwal"` di halaman profil. Formulir pemesanan penuh adalah lingkup Sprint 2.

### 2.3 Catatan Proses (Retrospektif)
* Checklist `[x]` di `sprint-1.md` harus mencerminkan AC yang benar-benar teruji, bukan sekadar file yang sudah dibuat.
* Code review PR wajib mengecek middleware/otorisasi pada setiap rute baru.

---

## 🛠️ 3. Usulan Lingkup Sprint 2 — MVP End-to-End

> Usulan ini **bukan** bagian dari Sprint 1. Item diambil dari epic *Pemesanan & Pesanan*, *Pembayaran & Pendapatan*, dan *Ulasan* pada Product Backlog, lalu dinomori, diestimasi, dan dibagi final pada sesi **Sprint 2 Planning**. Pembagian di bawah hanya usulan awal mengikuti kedekatan modul.

```
┌─────────────────────────────────────────────────────────────────────────────────┐
│                           ALUR KERJA END-TO-END MVP                             │
├─────────────────┬───────────────────────────────┬───────────────────────────────┤
│    PELANGGAN    │         MITRA TERAPIS         │             ADMIN             │
├─────────────────┼───────────────────────────────┼───────────────────────────────┤
│ 1. Daftar/Login │ 1. Registrasi + Berkas   [S1] │ 1. Review & Approve Terapis   │
│ 2. Cari Terapis │ 2. Jadwal, Wilayah, Tarif[S1] │ 2. Kelola Katalog Layanan[S1] │
│ 3. Pesan Slot   │ 3. Terima Pesanan Masuk  [S2] │ 3. Pantau Pesanan & Komisi[S2]│
│ 4. Lacak Status │ 4. Konfirmasi & Mulai    [S2] │ 4. Log Audit Aktivitas   [S1] │
│ 5. Beri Ulasan  │ 5. Selesai & Saldo Masuk [S2] │                               │
└─────────────────┴───────────────────────────────┴───────────────────────────────┘
  Pelanggan: langkah 1–2 = Sprint 1, langkah 3–5 = Sprint 2
```

| Fitur MVP | Usulan Penanggung Jawab | Komponen |
|:---|:---|:---|
| **Formulir pemesanan** (layanan + tarif, tanggal & slot, alamat, keluhan kesehatan, ringkasan DP 30%) dan pembuatan `Order` | Rizaldy Ramadhan | `orders/create`, `orders`, `therapists.show` |
| **Penguncian slot otomatis**: slot yang dipesan berubah `available` → `booked` di dalam transaksi DB (cegah double booking). *Catatan: `blocked` dipakai untuk istirahat terapis, bukan untuk slot terpesan.* | Ikhwan Nur Hidayat | `time_slots.status` |
| **Portal pesanan masuk terapis** (`/portal-terapis/pesanan`): `pending_approval` → `confirmed` → `in_progress` → `completed`; saat selesai `therapist_earning` masuk ke `therapist_profiles.balance` | Ikhwan Nur Hidayat + Ayya Fitriana | `orders.status`, `balance` |
| **Riwayat & pelacakan pesanan pelanggan** (`/pesanan`), status timeline, batalkan bila belum berjalan | Rizaldy Ramadhan + Rizky Saputra (menu "Pesanan Saya" di navigasi) | `orders/index`, `orders/show` |
| **Ulasan rating 1–5** setelah sesi `completed`, memperbarui `average_rating` & `total_reviews` | Rizaldy Ramadhan + Rizky Saputra | `reviews` |
| **Pemantauan pesanan admin** (`/admin/orders`): nomor, pelanggan, terapis, layanan, waktu, status, total, komisi platform vs pendapatan terapis (sesuai `PlatformSetting`) | Zahra Daniah | `admin/orders`, `PlatformSetting` |
| **Pencarian terpadu**: filter tanggal/jam PBI 10 digabung ke `/terapis` | Irfani Zahra + Aditya Wildan | `TherapistSearchController`, `time_slots` |

---

## 🏁 4. Langkah Selanjutnya

1. Semua anggota: `git checkout sprint-1-review && git pull origin sprint-1-review`.
2. Kerjakan **Bagian 2 (carry-over)** terlebih dahulu — mulai dari celah keamanan rute verifikasi terapis.
3. Setiap perbaikan disertai feature test dan PR yang di-review minimal 1 rekan.
4. Setelah carry-over selesai, adakan **Sprint 2 Planning** untuk memfinalisasi Bagian 3.
5. Uji alur bersama memakai akun dummy: `pelanggan.siti@pijatnetra.id` → `terapis.ahmad@pijatnetra.id` → `admin@pijatnetra.id` (kata sandi `password123`).
