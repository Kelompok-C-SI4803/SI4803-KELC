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

## 🚀 6. Petunjuk Instalasi & Menjalankan Proyek Lokal

### 6.1 Prasyarat Sistem
- **PHP** versi 8.2 atau 8.3+ (ekstensi `sqlite3`, `curl`, `mbstring`, `openssl`, `pdo_sqlite` aktif)
- **Composer** versi 2.x
- **Node.js** v20+ & **NPM**

### 6.2 Langkah Instalasi
1. **Clone Repositori:**
   ```bash
   git clone https://github.com/Kelompok-C-SI4803/SI4803-KELC.git
   cd SI4803-KELC
   ```

2. **Instal Dependensi PHP:**
   ```bash
   composer install
   ```

3. **Konfigurasi Environment:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. **Jalankan Migrasi Database:**
   ```bash
   touch database/database.sqlite
   php artisan migrate
   ```

5. **Instal Dependensi Frontend (Opsional untuk asset build):**
   ```bash
   npm install
   ```

6. **Jalankan Server Lokal:**
   ```bash
   php artisan serve
   ```
   Buka peramban di: `http://127.0.0.1:8000`

---

## 📁 7. Struktur Direktori Proyek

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
│   ├── README.md                      # Prinsip Perencanaan Sprint
│   └── sprint-1.md                    # Detail Pembagian Tugas PBI Sprint 1 untuk 7 Anggota
├── app/                               # Logika Aplikasi Laravel
├── config/                            # Konfigurasi Laravel
├── database/                          # Migrasi & Seeder Database
├── public/                            # File publik (entry point index.php, aset)
├── resources/
│   └── views/
│       └── welcome.blade.php          # Landing Page PijatNetra (Palet Biru, Putih, Hitam)
├── routes/                            # Definisi rute web & API
└── tests/                             # Pengujian otomatis (Unit & Feature Test)
```

---

## 📄 8. Lisensi & Hak Cipta
Hak cipta proyek dimiliki oleh **Kelompok A-C SI-48-03**, Telkom University. Dikembangkan untuk keperluan akademis dan pemberdayaan inklusif.
