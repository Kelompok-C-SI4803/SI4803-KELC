# Tinjauan Sprint 1 (Sprint 1 Review) & Rencana Integrasi Menuju MVP

> **Proyek:** PijatNetra — Sistem Informasi Manajemen dan Pemesanan Layanan Terapi Pijat Tunanetra  
> **Kelompok:** A-C (SI-48-03)  
> **Tanggal Tinjauan:** 30 Oktober 2026  
> **Status Integrasi:** PR #23 Merged ke `sprint-1-review`  
> **Hasil Pengujian Otomatis:** 92 Tests Passed (100% Lolos)

---

## 📌 1. Latar Belakang & Ringkasan Hasil Tinjauan

Pada akhir siklus Sprint 1, seluruh 10 Product Backlog Item (PBI) yang ditugaskan kepada 7 anggota tim telah berhasil diimplementasikan secara individual pada branch masing-masing dan diintegrasikan ke branch `sprint-1-review`.

Namun, evaluasi terhadap produk menunjukkan bahwa **produk belum memenuhi kriteria Minimum Viable Product (MVP) yang utuh**. Kondisi sistem saat ini masih berupa potongan-potongan fitur terisolasi (fitur berdiri sendiri-sendiri) dan **belum memiliki alur kerja menyeluruh (*end-to-end workflow*) yang menghubungkan ketiga aktor utama**:

1. **Pelanggan (Customer):** Baru dapat mendaftar, login, dan melihat daftar/profil terapis, namun tombol *"Pesan Sekarang"* masih berupa tautan buntu (`#jadwal`), belum ada alur pengisian formulir reservasi, belum ada pembuatan data `Order`, serta belum ada pelacakan status pesanan (*Pesanan Saya*).
2. **Mitra Terapis (Therapist):** Dapat mendaftar, mengatur jadwal mingguan, area, dan tarif, namun **tidak memiliki antarmuka untuk menerima pesanan masuk**, tidak dapat mengonfirmasi janji temu, dan tidak dapat mengubah status pesanan (mulai terapi hingga selesai untuk menerima pendapatan).
3. **Admin Platform (Administrator):** Dapat memverifikasi berkas terapis dan mengatur katalog layanan, namun belum dapat memantau pesanan aktif maupun total transaksi riil di platform.

---

## 🔍 2. Audit Kelengkapan PBI 1 (Rizky Saputra Al Amir)

### Profil PBI
- **Nama Anggota:** Rizky Saputra Al Amir (NIM: 102022430003)
- **Item PBI:** PBI 1 — Autentikasi Pengguna & Pengelolaan Profil (16 Jam)
- **User Story:** *"Sebagai pengguna, saya ingin mendaftar, masuk, mengatur ulang kata sandi, dan mengelola profil saya agar saya dapat menggunakan platform sesuai peran saya secara aman."*

### Hasil Verifikasi Kriteria Penerimaan (Acceptance Criteria)
| No | Kriteria Penerimaan | Status | Bukti Implementasi Teknis |
|:---:|:---|:---:|:---|
| 1 | Pendaftaran akun (nama, email unik, no. telepon, password aman, pilihan peran customer/terapis) | **SELESAI** | [`RegisterController.php`](file:///home/eka/Documents/GitHub/Kelompok-C/app/Http/Controllers/Auth/RegisterController.php), [`register.blade.php`](file:///home/eka/Documents/GitHub/Kelompok-C/resources/views/auth/register.blade.php), 10 Feature Tests lulus. |
| 2 | Login dengan rate-limiting / pembatasan percobaan gagal | **SELESAI** | [`LoginController.php`](file:///home/eka/Documents/GitHub/Kelompok-C/app/Http/Controllers/Auth/LoginController.php) menggunakan `RateLimiter::tooManyAttempts()` maksimal 5 kali. |
| 3 | Lupa & reset kata sandi via email token | **SELESAI** | [`ForgotPasswordController.php`](file:///home/eka/Documents/GitHub/Kelompok-C/app/Http/Controllers/Auth/ForgotPasswordController.php) & [`ResetPasswordController.php`](file:///home/eka/Documents/GitHub/Kelompok-C/app/Http/Controllers/Auth/ResetPasswordController.php). |
| 4 | Manajemen profil (update nama, email, telepon, avatar ke storage publik, ubah password) | **SELESAI** | [`ProfileController.php`](file:///home/eka/Documents/GitHub/Kelompok-C/app/Http/Controllers/ProfileController.php), [`edit.blade.php`](file:///home/eka/Documents/GitHub/Kelompok-C/resources/views/profile/edit.blade.php), 12 Feature Tests lulus. |
| 5 | Aksesibilitas pendaftaran dari Landing Page | **SELESAI** | Tautan *"Daftar Akun"* telah ditambahkan ke navigasi dan tab peran pelanggan di [`welcome.blade.php`](file:///home/eka/Documents/GitHub/Kelompok-C/resources/views/welcome.blade.php) sehingga calon pelanggan dapat langsung mendaftar. |

**Kesimpulan PBI 1:** Seluruh fungsionalitas dan kriteria penerimaan PBI 1 telah **LENGKAP dan TERVERIFIKASI**.

---

## 🛠️ 3. Rincian Tugas Anggota Tim Menuju MVP Utuh (End-to-End Workflow)

Agar aplikasi PijatNetra siap diuji coba (*functional MVP*) pada siklus berikutnya, berikut rincian tugas spesifik yang wajib dikerjakan oleh masing-masing anggota tim:

```
┌─────────────────────────────────────────────────────────────────────────────────┐
│                           ALUR KERJA END-TO-END MVP                            │
├─────────────────┬───────────────────────────────┬───────────────────────────────┤
│    PELANGGAN    │         MITRA TERAPIS         │             ADMIN             │
├─────────────────┼───────────────────────────────┼───────────────────────────────┤
│ 1. Daftar/Login │ 1. Registrasi + Berkas        │ 1. Review & Approve Terapis   │
│ 2. Cari Terapis │ 2. Atur Jadwal, Wilayah, Tarif│ 2. Kelola Katalog Layanan     │
│ 3. Pesan Slot   │ 3. Terima Pesanan Masuk       │ 3. Pantau Pesanan & Komisi    │
│ 4. Lacak Status │ 4. Konfirmasi & Mulai Sesi    │ 4. Log Audit Aktivitas        │
│ 5. Beri Ulasan  │ 5. Selesaikan & Terima Saldo  │                               │
└─────────────────┴───────────────────────────────┴───────────────────────────────┘
```

---

### 1. 👤 Rizky Saputra Al Amir (102022430003) — PBI 1: Akun & Profil
* **Kondisi Saat Ini:** Backend dan form autentikasi/profil lengkap.
* **Tugas Penyempurnaan MVP:**
  1. **Smart Post-Login Redirection:** Sesuaikan rute tujuan pasca-login berdasarkan peran pengguna:
     - `admin` &rarr; arahkan langsung ke Dasbor Admin (`/admin`).
     - `therapist` &rarr; arahkan ke Portal Terapis (`/portal-terapis`).
     - `customer` &rarr; arahkan ke halaman Cari Terapis (`/terapis`) atau Riwayat Pesanan (`/pesanan`).
  2. **Integrasi Tab Pesanan di Profil Pengguna:** Tambahkan tautan cepat *"Pesanan Saya"* di antarmuka navigasi profil pelanggan.

---

### 2. 👤 Ayya Fitriana Nafik (102022400216) — PBI 2 & PBI 33-A: Registrasi Mitra & Proteksi Dokumen
* **Kondisi Saat Ini:** Multi-step form terapis dan upload dokumen ke direktori privat (`storage/app/private/documents/`) sudah berfungsi.
* **Tugas Penyempurnaan MVP:**
  1. **Halaman Status Menunggu Verifikasi:** Buat tampilan khusus saat akun terapis berstatus `pending` melakukan login. Tampilkan status: *"Pendaftaran Anda sedang ditinjau oleh Admin. Anda belum dapat menerima pesanan sebelum diverifikasi."*
  2. **Penanganan Akun Ditolak:** Jika status terapis diubah menjadi `rejected` oleh admin, tampilkan alasan penolakan dan tombol untuk mengunggah ulang dokumen revisi.
  3. **Proteksi Hak Praktik:** Pastikan middleware memblokir terapis yang belum berstatus `approved` agar tidak dapat mengakses fitur operasional jadwal maupun menerima order.

---

### 3. 👤 Irfani Zahra (102022400144) — PBI 3 & PBI 10: Verifikasi Berkas & Pencarian Jadwal
* **Kondisi Saat Ini:** Verifikasi admin sudah berjalan. Halaman pencarian jadwal (`/schedules/search`) masih berdiri sendiri menggunakan tabel hari dan styling Tailwind CDN mentah.
* **Tugas Penyempurnaan MVP:**
  1. **Integrasi Pencarian Jadwal ke Alur Utama:** Hubungkan filter pencarian tanggal dan jam (PBI 10) dengan halaman pencarian terapis (`/terapis`). Pelanggan harus bisa memilih *Tanggal* dan *Jam*, lalu query mencari terapis yang memiliki relasi `time_slots` berstatus `available`.
  2. **Penyelarasan Tampilan Layout:** Migrasikan `resources/views/schedules/search.blade.php` agar menggunakan layout utama (`@extends('layouts.app')`) dengan palet Blue, White, Black standar proyek tanpa dependensi Tailwind CDN eksternal.
  3. **Pesan Alternatif Jadwal Kosong:** Tampilkan rekomendasi slot jam terdekat jika waktu yang dicari pelanggan sedang penuh atau libur.

---

### 4. 👤 Zahra Daniah (102022400118) — PBI 5: Dasbor Admin, Katalog Layanan & Komisi
* **Kondisi Saat Ini:** CRUD Layanan, riwayat konfigurasi, dan pengaturan persentase komisi sudah selesai via PR #23.
* **Tugas Penyempurnaan MVP:**
  1. **Halaman Pemantauan Pesanan Platform (`/admin/orders`):** Buat antarmuka bagi admin untuk memantau seluruh transaksi pemesanan yang terjadi di platform:
     - Nomor Pesanan, Pelanggan, Terapis, Layanan, Waktu Booking, Alamat.
     - Status Pesanan (*Pending, Dikonfirmasi, Berlangsung, Selesai, Dibatalkan*).
     - Pembagian Finansial: Total Tarif, Komisi Platform (10%), Pendapatan Bersih Terapis (90%).
  2. **Koneksi Metrik Riil di Dasbor Admin:** Sambungkan kartu ringkasan di `resources/views/admin/dashboard.blade.php` ke tabel `orders` riil agar metrik tidak lagi kosong.

---

### 5. 👤 Muhammad Aditya Wildan (102022400055) — PBI 6 & PBI 33-B: Pencarian Multifaktor & RBAC
* **Kondisi Saat Ini:** Query pencarian terapis dinamis dan filter kecamatan/harga/rating sudah berfungsi. Middleware `role` sudah aktif.
* **Tugas Penyempurnaan MVP:**
  1. **Aksesibilitas Tamu (Guest) pada Pencarian:** Saat ini route `/terapis` dilindungi `role:customer` sehingga tamu langsung di-redirect ke login. Ubah agar tamu tetap dapat melihat katalog terapis (katalog terbuka), namun saat menekan tombol pemesanan barulah diarahkan untuk login/register sebagai pelanggan.
  2. **Aksi Kartu Terapis:** Pastikan setiap kartu hasil pencarian di `resources/views/therapists/search.blade.php` memiliki tombol yang jelas menuju halaman profil terapis (`/terapis/{id}`) dan langsung memulai pemesanan.

---

### 6. 👤 Ikhwan Nur Hidayat (102022400162) — PBI 8 & PBI 33-C: Jadwal Kerja Mingguan & Slot Waktu
* **Kondisi Saat Ini:** Pengaturan jam kerja Senin–Minggu dan slot waktu terapis sudah dapat disimpan. Log audit konfigurasi sudah berjalan.
* **Tugas Penyempurnaan MVP:**
  1. **Penguncian Slot Otomatis (*Auto-lock*):** Ketika pelanggan memilih slot tertentu saat memesan, ubah status `time_slots.status` dari `available` menjadi `blocked` agar slot tersebut tidak dapat dipesan lagi oleh pelanggan lain (mencegah *double booking*).
  2. **Generator Slot Kalender:** Pastikan sistem dapat menghasilkan slot waktu untuk beberapa hari ke depan secara otomatis mengacu pada jam operasional mingguan terapis.
  3. **Portal Pesanan Masuk untuk Terapis (`/portal-terapis/pesanan`):** Bangun halaman daftar janji temu yang masuk bagi terapis tunanetra, dilengkapi pembacaan data pelanggan, layanan, alamat, dan keluhan kesehatan, serta tombol aksi untuk:
     - **Konfirmasi Pesanan** (`pending_approval` &rarr; `confirmed`).
     - **Mulai Sesi Terapi** (`confirmed` &rarr; `in_progress`).
     - **Selesaikan Terapi** (`in_progress` &rarr; `completed`), yang otomatis menambah saldo dompet pendapatan terapis.

---

### 7. 👤 Rizaldy Ramadhan (102022430064) — PBI 7 & PBI 9: Halaman Profil Terapis, Tarif & Wilayah
* **Kondisi Saat Ini:** Halaman profil terapis (`/terapis/{id}`), pengaturan wilayah, dan pengaturan tarif mandiri sudah ada.
* **Tugas Penyempurnaan MVP:**
  1. **Hubungkan Tombol "Pesan Sekarang":** Perbaiki baris 88 pada [`resources/views/therapists/show.blade.php`](file:///home/eka/Documents/GitHub/Kelompok-C/resources/views/therapists/show.blade.php) yang saat ini masih berupa `<a href="#jadwal">`. Ganti tautan tersebut menjadi tautan ke alur formulir pemesanan layanan terapis terkait.
  2. **Formulir Pemesanan Sesi Terapi (`orders/create.blade.php`):** Bangun form pemesanan yang mencakup:
     - Pemilihan layanan yang ditawarkan terapis beserta tarifnya.
     - Pemilihan tanggal & waktu janji temu.
     - Pengisian alamat kedatangan lengkap.
     - Pengisian keluhan tubuh/catatan kesehatan.
     - Ringkasan biaya (Uang muka DP 30% dan pelunasan di lokasi).
  3. **Halaman Riwayat Pesanan Pelanggan (`orders/index.blade.php` & `show.blade.php`):** Tampilkan daftar pesanan aktif pelanggan, status timeline sesi, tombol batalkan (jika belum berjalan), dan form pemberian ulasan bintang 1–5 setelah sesi selesai.

---

## 📊 4. Matriks Integrasi Antar-Anggota

| Fitur MVP yang Dibutuhkan | Anggota Penanggung Jawab | Ketergantungan Komponen |
|:---|:---|:---|
| **Alur Pendaftaran Pelanggan** | Rizky Saputra (PBI 1) | `welcome.blade.php`, `auth.register` |
| **Pencarian Terpadu (Layanan + Jadwal)** | Aditya Wildan (PBI 6) + Irfani Zahra (PBI 10) | `TherapistSearchController`, `time_slots` |
| **Formulir Booking Pelanggan** | Rizaldy Ramadhan (PBI 7) + Ikhwan Nur (PBI 8) | `therapists.show`, `orders`, `time_slots` |
| **Eksekusi Pesanan Terapis (Konfirmasi & Selesai)** | Ikhwan Nur Hidayat (PBI 8) + Ayya Fitriana (PBI 2) | `portal-terapis`, `orders.status` |
| **Pemantauan Pesanan & Komisi Admin** | Zahra Daniah (PBI 5) + Irfani Zahra (PBI 3) | `admin/orders`, `PlatformSetting` |
| **Ulasan & Rating Pasca-Sesi** | Rizaldy Ramadhan (PBI 7) + Rizky Saputra (PBI 1) | `reviews`, `average_rating` |

---

## 🏁 5. Rekomendasi Langkah Selanjutnya

1. **Sinkronisasi Kode Anggota:** Seluruh anggota menarik (*pull*) commit terbaru dari branch `sprint-1-review` (`git pull origin sprint-1-review`).
2. **Implementasi Kolaboratif Alur Order:**
   - Hubungkan tautan *"Pesan Sekarang"* pada halaman profil terapis ke formulir reservasi.
   - Sambungkan pemilihan slot jadwal ke tabel `orders`.
   - Sediakan tombol konfirmasi & penyelesaian order di portal terapis.
   - Sediakan tabel monitoring order di panel admin.
3. **Pengujian Integrasi Bersama:** Jalankan skenario pemesanan utuh dari akun pelanggan dummy (`pelanggan.siti@pijatnetra.id`) &rarr; diterima oleh akun terapis dummy (`terapis.ahmad@pijatnetra.id`) &rarr; dipantau oleh akun admin dummy (`admin@pijatnetra.id`).
