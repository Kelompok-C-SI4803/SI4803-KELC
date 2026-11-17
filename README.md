# PijatNetra: Sistem Informasi Manajemen & Pemesanan Layanan Terapi Pijat Tunanetra

[![Laravel Version](https://img.shields.io/badge/Laravel-11.x-red.svg)](https://laravel.com)
[![PHP Version](https://img.shields.io/badge/PHP-8.3%2B-blue.svg)](https://www.php.net)
[![SDG 8](https://img.shields.io/badge/SDG-8%20Decent%20Work-darkred.svg)](https://sdgs.un.org/goals/goal8)
[![SDG 10](https://img.shields.io/badge/SDG-10%20Reduced%20Inequalities-purple.svg)](https://sdgs.un.org/goals/goal10)

> **Proyek Mata Kuliah Pengembangan Sistem Informasi (SI-48-03) — Kelompok A-C**  
> Repositori resmi pengembangan sistem informasi manajemen dan reservasi layanan terapi pijat tunanetra bersertifikasi berbasis Agile Scrum.

---

## 📌 1. Tentang Proyek

### 1.1 Latar Belakang & Tujuan
Banyak terapis pijat tunanetra memiliki keahlian tinggi dan sertifikasi resmi, namun menghadapi hambatan aksesibilitas digital dan saluran pemasaran modern untuk menjangkau pelanggan secara mandiri. **PijatNetra** dibangun sebagai platform inklusif yang menjembatani pelanggan dan terapis tunanetra secara transparan, aman, dan tanpa perantara yang merugikan.

Aplikasi ini mengedepankan prinsip aksesibilitas digital penuh (kompatibel dengan pembaca layar *TalkBack* dan *VoiceOver*), sehingga rekan terapis disabilitas netra dapat mengoperasikan jadwal, menerima pesanan, dan mengelola pendapatan secara berdikari.

### 1.2 Keselarasan dengan Sustainable Development Goals (SDGs)
1. **SDG 8 (Pekerjaan Layak dan Pertumbuhan Ekonomi):**  
   Memberdayakan terapis tunanetra dengan akses pasar yang adil, perlindungan kompensasi pembatalan, dan transparansi bagi hasil komisi.
2. **SDG 10 (Berkurangnya Kesenjangan):**  
   Mengurangi kesenjangan digital dan sosial melalui teknologi inklusif yang dirancang ramah disabilitas dan mudah diakses semua kalangan.

---

## 👥 2. Tim Pengembang (Kelompok A-C)

| No | NIM | Nama Lengkap | Peran / Fokus Sprint 1 |
|:---:|:---:|:---|:---|
| 1 | **102022430003** | Rizky Saputra Al Amir | Manajemen Akun, Autentikasi Pengguna & Profil (PBI 1) |
| 2 | **102022400216** | Ayya Fitriana Nafik | Pendaftaran Terapis & Unggah Berkas Verifikasi (PBI 2) |
| 3 | **102022400144** | Irfani Zahra | Verifikasi Berkas Terapis oleh Admin (PBI 3) & Pencarian Jadwal (PBI 10) |
| 4 | **102022400055** | Muhammad Aditya Wildan | Pencarian & Filter Terapis (PBI 6) & Arsitektur RBAC (PBI 33) |
| 5 | **102022400162** | Ikhwan Nur Hidayat | Manajemen Slot & Jam Kerja Terapis (PBI 8) & Audit Log (PBI 33) |
| 6 | **102022400118** | Zahra Daniah | Dasbor Admin, Manajemen Katalog & Komisi (PBI 5) |
| 7 | **102022430064** | Rizaldy Ramadhan | Wilayah & Tarif Terapis (PBI 9) & Profil Detail Terapis (PBI 7) |

---

## 📐 3. Tiga Aktor Utama (Peran Pengguna)

1. **Pelanggan (Customer):**  
   Mencari terapis terdekat, memfilter berdasarkan jenis layanan, tarif, dan ketersediaan waktu, memesan janji temu, dan memberikan rating/ulasan.
2. **Terapis Tunanetra:**  
   Mendaftar dengan dokumen legal/sertifikat, mengatur jadwal operasional mingguan, membuka/menutup slot waktu, menerima notifikasi pesanan ramah suara, dan memantau saldo dompet digital.
3. **Admin Platform:**  
   Meninjau kelayakan dan sertifikat pendaftaran terapis (Approve/Reject), mengelola katalog jenis layanan, menentukan persentase komisi platform, memoderasi ulasan, dan mengaudit keamanan transaksi.

---

## 📝 4. Standarisasi Pesan Commit (Conventional Commits)

Seluruh anggota kelompok **WAJIB** mematuhi format commit standar di bawah ini untuk menjaga riwayat git tetap terstruktur, informatif, dan mudah diaudit.

### 4.1 Struktur Format Commit
```text
<type>(<scope>): <subject>

[optional body]

[optional footer(s)]
```

### 4.2 Tipe Commit (`type`)
| Type | Deskripsi | Kapan Digunakan? |
|:---|:---|:---|
| `feat` | Fitur baru | Penambahan fungsionalitas baru dari Product Backlog Item (PBI) |
| `fix` | Perbaikan bug | Memperbaiki kesalahan logika, error exception, atau bug tampilan |
| `docs` | Dokumentasi | Mengubah atau menambah dokumentasi (README, Sprint docs, Panduan) |
| `style` | Tampilan & Gaya | Perubahan CSS, formatting kode tanpa mengubah logika fitur |
| `refactor` | Refaktor kode | Restrukturisasi kode tanpa mengubah perilaku fitur yang sudah ada |
| `perf` | Optimasi performa | Optimasi query database, caching, atau pemuatan aset |
| `test` | Pengujian unit/fitur | Menambah atau memperbaiki automated testing (Pest / PHPUnit) |
| `chore` | Tugas pemeliharaan | Pembaruan dependensi (Composer/NPM), konfigurasi environment |
| `ci` | Integrasi Berkelanjutan | Konfigurasi pipeline CI/CD atau workflow GitHub Actions |
| `revert` | Pembatalan | Membatalkan perubahan commit sebelumnya |

### 4.3 Ketentuan Penulisan
1. **Scope (`scope`):** Menyebutkan modul atau PBI yang diubah (misal: `auth`, `pbi-1`, `terapis`, `jadwal`, `admin`, `ui`).
2. **Subject (`subject`):**
   - Gunakan kalimat imperatif (perintah) dalam bahasa Indonesia atau Inggris (konsisten).
   - Huruf kecil di awal baris subject (lowercase).
   - **JANGAN** menggunakan tanda titik `.` di akhir kalimat subject.
   - Maksimum 72 karakter untuk baris pertama.

### 4.4 Contoh Pesan Commit yang BENAR ✅
```bash
feat(pbi-1): tambah formulir registrasi dan reset kata sandi pelanggan
feat(pbi-2): buat upload dokumen sertifikat dan ktp untuk terapis
fix(jadwal): perbaiki validasi tumpang tindih slot jam terapis
docs(sprint): tambahkan pembagian tugas pbi pada sprint 1
style(landing): sesuaikan kontras warna palet biru putih hitam
refactor(auth): pisahkan middleware role customer dan therapist
test(admin): tambah unit test verifikasi persetujuan pendaftaran terapis
chore(deps): update laravel framework ke v11.x
```

### 4.5 Contoh Pesan Commit yang SALAH ❌
```bash
❌ git commit -m "update code"              # Tidak ada type, scope, dan tidak informatif
❌ git commit -m "fix: bug."                # Terlalu singkat dan memakai titik di akhir
❌ git commit -m "menambahkan fitur login"  # Tidak memakai konvensi Conventional Commits
❌ git commit -m "FEAT(AUTH): LOGIN BARU"   # Tidak menggunakan huruf kecil
```

### 4.6 Standar Penamaan Git Branch
Gunakan pola penamaan branch berikut saat bekerja pada tugas masing-masing:
- Fitur baru: `feature/pbi-<nomor>-<deskripsi-singkat>` (contoh: `feature/pbi-1-auth-user`)
- Perbaikan bug: `fix/<deskripsi-bug>` (contoh: `fix/conflict-slot-booking`)
- Dokumentasi: `docs/<nama-dokumen>` (contoh: `docs/sprint-1-breakdown`)

### 4.7 Aturan Perlindungan Branch `main` (Merge & Pull Request Policy) 🔒
Untuk menjamin integritas kode dan alur Scrum yang teratur:
1. **Hanya `@ProsperousJoy` yang Diizinkan Melakukan Merge ke `main`:**
   - Semua anggota kelompok **wajib** bekerja pada branch fitur masing-masing dan mengajukan **Pull Request (PR)** ke branch `main`.
   - Tidak diperkenankan melakukan *direct push* ke `main` oleh anggota selain `@ProsperousJoy`.
2. **Penegakan Otomatis (CI Workflow):**
   - Workflow GitHub Actions [`.github/workflows/main-branch-enforcement.yml`](file:///home/eka/Documents/GitHub/Kelompok-C/.github/workflows/main-branch-enforcement.yml) akan memverifikasi setiap PR dan push ke branch `main`.
   - PR dari anggota tim hanya dapat di-merge setelah mendapatkan peninjauan dan persetujuan resmi (*Approved Review*) dari **`@ProsperousJoy`**.

---

## 🎨 5. Pedoman Desain & Aksesibilitas Visual

Sesuai arahan desain sistem:
1. **Palet Warna Utama:**
   - **Biru (Primary Blue):** `#1d4ed8` / `#2563eb` / `#1e3a8a` (Kredibilitas, kepercayaan, penanda aksi interaktif).
   - **Putih (Pure & Off-White):** `#ffffff` / `#f8fafc` (Latar belakang bersih, kontras tinggi).
   - **Hitam (Deep Dark):** `#090d16` / `#111827` (Teks terbaca tajam, batas kontras tinggi).
2. **Tanpa Efek Glow (No Glow Effects):**
   - Menghindari `box-shadow` berpendar, efek neon, atau `filter: drop-shadow(...)` yang mengaburkan batas elemen bagi pengguna dengan gangguan penglihatan parsial (low-vision).
   - Menggunakan garis tepi tegas (*tactile crisp borders*) `border: 2px solid ...`.
3. **Standar Aksesibilitas WCAG 2.1 AA:**
   - Seluruh tombol dan tautan memiliki label ARIA yang jelas.
   - Dilengkapi *skip link* untuk navigasi cepat menggunakan keyboard / pembaca layar.
   - Pilihan pengubah ukuran font dinamis langsung pada halaman.

---

## 🗄️ 6. Struktur Basis Data (MySQL Database Schema)

Basis data sistem dikonfigurasi menggunakan **MySQL 8.x** dengan nama database `pijatnetra`. Struktur tabel dirancang untuk mencakup seluruh kebutuhan **33 Product Backlog Items (PBI)** dengan relasi yang terintegrasi penuh.

### 6.1 Diagram Relasi Entitas (ERD)
```mermaid
erDiagram
    users ||--o| therapist_profiles : "has one"
    users ||--o| customer_health_records : "has one"
    users ||--o{ orders : "places as customer"
    users ||--o{ transactions : "owns"
    users ||--o{ reviews : "writes"
    users ||--o{ audit_logs : "triggers"

    therapist_profiles ||--o{ therapist_documents : "uploads"
    therapist_profiles ||--o{ therapist_services : "configures"
    services ||--o{ therapist_services : "catalog"
    therapist_profiles ||--o{ therapist_service_areas : "covers"
    service_areas ||--o{ therapist_service_areas : "territory"

    therapist_profiles ||--o{ therapist_schedules : "weekly hours"
    therapist_profiles ||--o{ time_slots : "generates"
    therapist_profiles ||--o{ orders : "receives"
    therapist_profiles ||--o{ reviews : "rated in"

    services ||--o{ orders : "booked in"
    time_slots ||--o| orders : "reserved by"
    orders ||--o{ transactions : "paid through"
    orders ||--o| reviews : "produces"
```

### 6.2 Ringkasan Entitas & Pemetaan PBI

| No | Nama Tabel | Deskripsi & Fungsionalitas | PBI Terkait |
|:---:|:---|:---|:---:|
| 1 | `users` | Akun pengguna utama (Pelanggan, Terapis, Admin) dilengkapi atribut `role`, `phone`, `avatar`, dan `is_active` | PBI 1, 4, 33 |
| 2 | `therapist_profiles` | Profil terapis mencakup NIK terenkripsi, status verifikasi (`pending`, `approved`, `rejected`), saldo dompet digital, poin reward, dan rating rata-rata | PBI 2, 3, 21, 27 |
| 3 | `therapist_documents` | Berkas verifikasi legal terapis (KTP, sertifikat keahlian, surat izin) tersimpan privat | PBI 2, 33 |
| 4 | `services` | Katalog master kategori layanan terapi (Pijat Tradisional, Refleksi, Akupresur, dll.) beserta harga dasar acuan | PBI 5, 7 |
| 5 | `therapist_services` | Kustomisasi tarif dan durasi per layanan yang ditawarkan secara mandiri oleh terapis | PBI 7, 9 |
| 6 | `service_areas` | Master data wilayah operasional (Kota, Kecamatan, Kelurahan, Kode Pos) | PBI 9, 10 |
| 7 | `therapist_service_areas` | Pemetaan wilayah jangkauan operasional terapis beserta tarif tambahan transportasi | PBI 9, 10 |
| 8 | `therapist_schedules` | Konfigurasi jam operasional mingguan terapis (Senin - Minggu) dan penanda hari libur | PBI 8 |
| 9 | `time_slots` | Generator slot waktu harian berstatus `available`, `blocked`, dan `booked` (kunci otomatis anti-bentrok) | PBI 8, 9, 11 |
| 10 | `customer_health_records` | Riwayat kondisi kesehatan pelanggan, area fokus pemijatan, kontraindikasi, serta izin akses terapis | PBI 16, 17 |
| 11 | `orders` | Siklus hidup reservasi (`pending_approval`, `confirmed`, `therapist_arrived`, `in_progress`, `completed`, `cancelled`) beserta pencatatan *start/end argo* | PBI 11 - 25 |
| 12 | `transactions` | Riwayat mutasi transaksi keuangan (Uang Muka/DP, pelunasan e-wallet, kompensasi pembatalan, refund, dan penarikan saldo) | PBI 12, 26, 27 |
| 13 | `reviews` | Rating bintang (1-5) dan ulasan testimoni pelanggan dengan moderasi admin | PBI 22, 30, 31 |
| 14 | `audit_logs` | Jejak audit keamanan mencatat aktivitas kritis admin, IP address, user agent, serta nilai sebelum/sesudah perubahan | PBI 33 |
| 15 | `platform_settings` | Parameter global platform (persentase komisi platform, batas minimum DP, toleransi waktu pembatalan) | PBI 5 |

### 6.3 Data Awal (*Seed Data*) & Akun Uji Coba (*Placeholder Users*)

Untuk mempermudah pengujian fitur secara lokal (Sprint 1 Backlog Items), jalankan perintah:
```bash
php artisan db:seed
```

#### 📋 Tabel Akun Pengguna Dummy (*Placeholder Test Credentials*)

| Peran (*Role*) | Nama Pengguna | Alamat Email | Kata Sandi | Status Akun / Profil | Skenario Pengujian (*Testing Purpose*) |
|:---|:---|:---|:---|:---|:---|
| **Admin** | Administrator PijatNetra | `admin@pijatnetra.id` | `password123` | `is_active: true`<br>`admin` | Dasbor pemantauan, verifikasi berkas legal terapis (PBI 3), katalog master layanan (PBI 5), konfigurasi platform |
| **Mitra Terapis** *(Approved)* | Terapis Ahmad Hidayat | `terapis.ahmad@pijatnetra.id` | `password123` | `is_active: true`<br>`status: approved` | Akun terapis resmi yang telah disetujui admin, siap menerima pesanan layanan, rating 4.95 & saldo awal |
| **Mitra Terapis** *(Pending)* | Terapis Budi Santoso | `budi.therapist@gmail.com` | `password123` | `is_active: true`<br>`status: pending` | Pengujian alur verifikasi berkas oleh admin (PBI 3) & banner status menunggu persetujuan di halaman profil |
| **Pelanggan** *(Customer)* | Siti Rahmawati | `pelanggan.siti@pijatnetra.id` | `password123` | `is_active: true`<br>`customer` | Pengujian alur pemesanan pijat, pencarian jadwal terapis (PBI 10), ulasan layanan, dan edit profil |
| **Akun Nonaktif** | Akun Dinonaktifkan | `nonaktif@pijatnetra.id` | `password123` | `is_active: false`<br>`customer` | Pengujian mekanisme keamanan: sistem menolak autentikasi dan menampilkan pesan galat akun dinonaktifkan |

#### ⚙️ Data Master Platform Lainnya
- **Master Katalog Layanan:** 4 Layanan Terapi Dasar (Pijat Tradisional Kebugaran, Refleksi Kaki, Terapi Cedera Otot, Akupresur)
- **Master Wilayah Operasional:** 6 Wilayah Bandung Raya (Citeureup, Lengkong, Margasari, Malabar, Dago, Pasteur)
- **Pengaturan Platform:** Komisi Platform 10%, Minimum Uang Muka (DP) 30%, Grace Period Pembatalan Bebas Pinalti H-2

---

## 🚀 7. Petunjuk Instalasi & Menjalankan Proyek Lokal

### 7.1 Prasyarat Sistem
- **PHP** versi 8.2 atau 8.3+ (ekstensi `pdo_mysql`, `curl`, `mbstring`, `openssl` aktif)
- **MySQL** versi 8.0+
- **Composer** versi 2.x
- **Node.js** v20+ & **NPM**

### 7.2 Langkah Instalasi
1. **Clone Repositori:**
   ```bash
   git clone https://github.com/Kelompok-C-SI4803/SI4803-KELC.git
   cd SI4803-KELC
   ```

2. **Instal Dependensi PHP:**
   ```bash
   composer install
   ```

3. **Konfigurasi Environment MySQL:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Pastikan konfigurasi koneksi basis data pada berkas `.env` sesuai dengan MySQL lokal Anda:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=pijatnetra
   DB_USERNAME=root
   DB_PASSWORD=
   ```

4. **Buat Database & Jalankan Migrasi + Seeder:**
   ```bash
   mysql -u root -e "CREATE DATABASE IF NOT EXISTS pijatnetra;"
   php artisan migrate --seed
   ```

5. **Jalankan Server Lokal:**
   ```bash
   php artisan serve
   ```
   Buka peramban di: `http://127.0.0.1:8000`

---

## 📁 8. Struktur Direktori Proyek

```text
Kelompok-C/
├── Docs/                              # Dokumen spesifikasi & spreadsheet Product Backlog
│   └── Week 5 - Finalisasi Product Backlog.xlsx
├── modul 1/                           # Arsip tugas & penugasan Modul 1
│   ├── AnggotaKelompok.txt            # Daftar lengkap 7 anggota tim
│   ├── ProfileManagement.txt          # Catatan PBI Profile Management
│   ├── Sebagai admin, ... .txt        # Catatan PBI Verifikasi Admin
│   └── UploadData.txt                 # Catatan PBI Unggah Dokumen Terapis
├── sprints/                           # Perencanaan Sprint Aktif (Agile Scrum)
│   ├── README.md                      # Prinsip Perencanaan Sprint & indeks dokumen
│   └── sprint-1/                      # Seluruh dokumen Sprint 1
│       ├── sprint-1.md                # Detail Pembagian Tugas PBI Sprint 1 untuk 7 Anggota
│       ├── sprint-1-review.md         # Sprint Review & usulan lingkup Sprint 2
│       ├── panduan-gladi-sprint-1.md  # Panduan gladi & naskah demo presentasi
│       └── jarkoman/                  # Arsip pesan grup tim Sprint 1
├── app/
│   └── Models/                        # 14 Eloquent Models (User, TherapistProfile, Order, dll.)
├── database/
│   ├── migrations/                    # 17 Berkas Migrasi Database MySQL
│   └── seeders/                       # DatabaseSeeder (Data Awal Admin, Layanan & Wilayah)
├── public/                            # File publik (entry point index.php, aset)
├── resources/
│   └── views/
│       └── welcome.blade.php          # Landing Page PijatNetra (Palet Biru, Putih, Hitam)
├── routes/                            # Definisi rute web & API
└── tests/                             # Pengujian otomatis (Unit & Feature Test)
```

---

## 📄 9. Lisensi & Hak Cipta
Hak cipta proyek dimiliki oleh **Kelompok A-C SI-48-03**, Telkom University. Dikembangkan untuk keperluan akademis dan pemberdayaan inklusif.
