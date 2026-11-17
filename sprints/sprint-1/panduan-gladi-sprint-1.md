# Panduan Gladi Demo — Presentasi Sprint 1

> **Proyek:** PijatNetra — Kelompok A-C (SI-48-03)
> **Presentasi:** Senin, 2 November 2026, pukul 14.00 WIB
> **Branch:** `sprint-1-review` (seluruh PR Sprint 1 sudah di-merge, termasuk menu navigasi per peran PR #35; 148 test lolos)
> **Durasi demo:** ± 15 menit

Seluruh alur di bawah sudah diuji otomatis dari awal sampai akhir pada data hasil `migrate:fresh --seed`, dan seluruh tautan untuk tiap peran sudah ditelusuri: tidak ada tautan rusak, dan setiap halaman memiliki menu sesuai peran.

### Menu per Peran

| Peran | Menu Atas |
|:---|:---|
| Pelanggan | Cari Terapis · Cari Jadwal · Profil · Keluar |
| Terapis *approved* | Jadwal Kerja · Wilayah Layanan · Tarif Layanan · Profil · Keluar |
| Terapis *pending* / ditolak | Status Pendaftaran · Profil · Keluar |
| Admin | Dasbor Admin · Profil · Keluar (di panel admin: tab Dasbor, Katalog Layanan, Komisi, Riwayat Konfigurasi, Verifikasi Terapis, Log Audit) |

---

## 1. Persiapan Laptop Demo (sekali, ± 10 menit)

```bash
git checkout sprint-1-review
git pull origin sprint-1-review
composer install
npm install && npm run build
php artisan migrate:fresh --seed     # ⚠️ menghapus seluruh isi database lokal
php artisan storage:link
php artisan test                     # harus 148 test lolos
php artisan serve                    # buka http://localhost:8000
```

Siapkan juga **2 file PDF/JPG kecil (< 5 MB)** di Desktop untuk diunggah sebagai KTP dan sertifikat.

**Aturan demo:** semua perpindahan halaman lewat **menu atas / tombol**. **Jangan mengetik URL sama sekali.** (Uji ketik URL hanya dilakukan jika juri bertanya soal keamanan — lihat Bagian 6.)

**Tips:** buka 3 jendela browser berbeda (mis. Chrome biasa, Chrome Incognito, Firefox) supaya admin, terapis, dan pelanggan bisa login bersamaan tanpa harus logout.

### Akun Dummy (kata sandi semua: `password123`)

| Peran | Email | Kondisi Awal |
|:---|:---|:---|
| Admin | `admin@pijatnetra.id` | Aktif |
| Terapis | `terapis.ahmad@pijatnetra.id` | `approved`, **siap dicari**: tarif Pijat Tradisional Kebugaran Rp125.000 & Pijat Refleksi Rp115.000, wilayah Coblong · Dayeuhkolot · Bojongsoang, jam kerja 08:00–17:00 setiap hari (slot 14 hari ke depan) |
| Terapis | `budi.therapist@gmail.com` | `pending` (tanpa berkas) |
| Pelanggan | `pelanggan.siti@pijatnetra.id` | Aktif |
| Pelanggan | `nonaktif@pijatnetra.id` | Dinonaktifkan |

---

## 2. Pembagian Pembawa Demo

| Babak | Pembawa | PBI |
|:---|:---|:---|
| Pembukaan & Sprint Goal | Rizky | — |
| A. Keamanan & Login | Rizky + Aditya | PBI 1, PBI 33-B |
| B. Daftar Mitra Terapis | Ayya | PBI 2, PBI 33-A |
| C. Verifikasi Admin & Log Audit | Irfani + Ikhwan | PBI 3, PBI 33-C |
| D. Panel Admin | Zahra | PBI 5 |
| E. Persiapan Terapis (Jadwal, Wilayah, Tarif) | Ikhwan + Rizaldy | PBI 8, PBI 9 |
| F. Pencarian Pelanggan & Profil Terapis | Aditya + Irfani + Rizaldy | PBI 6, PBI 10, PBI 7 |
| Penutup & Rencana Sprint 2 | Rizky | — |

> Ahmad sudah tampil di **Cari Terapis** dan **Cari Jadwal** sejak awal (data seeder). Di babak E, Ahmad cukup **mengubah** data yang sudah ada.

---

## 3. Naskah Demo

### Pembukaan (1 menit) — Rizky
- Sprint Goal: *fondasi* — autentikasi berbasis peran, registrasi & verifikasi terapis, pencarian, dan manajemen jadwal.
- 10 PBI, 7 anggota, 148 automated test.

### A. Keamanan & Login (2 menit) — Rizky + Aditya

| # | Langkah | Hasil yang Diharapkan |
|:---:|:---|:---|
| A1 | Buka beranda sebagai tamu, tunjukkan menu atas | Hanya ada **Masuk**, **Daftar Akun**, **Daftar Mitra** — tamu tidak mendapat menu admin/portal |
| A2 | Klik **Daftar Akun** | Form daftar: nama, email unik, telepon, password min. 8 karakter, pilih peran **Pelanggan / Terapis** (jangan dikirim — Ayya mendaftar di babak B) |
| A3 | Klik **Masuk** → tunjukkan tautan **Lupa kata sandi** | Halaman reset kata sandi via token email (jangan dikirim) |
| A4 | Kembali ke **Masuk**, login `nonaktif@pijatnetra.id` / `password123` | Ditolak: *"Akun Anda saat ini dinonaktifkan…"* |
| A5 | *(opsional)* Login 6× dengan email karangan (mis. `coba@pijatnetra.id`) + password salah | Percobaan ke-6 ditolak: *"Terlalu banyak percobaan…"* (rate limit). **Jangan pakai akun demo** — akunnya terkunci ± 1 menit |
| A6 | Sebut: tiap peran langsung masuk ke halamannya dan mendapat menu sesuai peran | Ditunjukkan langsung di babak C, E, F |

### B. Daftar Mitra Terapis (2 menit) — Ayya

| # | Langkah | Hasil yang Diharapkan |
|:---:|:---|:---|
| B1 | Beranda → **Daftar Mitra** | Form daftar terbuka dengan peran **Terapis** terpilih |
| B2 | Isi: nama `Terapis Demo`, email `demo.terapis@pijatnetra.id`, telepon, password `password123`, bio (min. 20 karakter), pengalaman `5`, NIK 16 digit, unggah KTP & sertifikat | — |
| B3 | Kirim | Masuk ke halaman **Menunggu Verifikasi Admin** |
| B4 | Tunjukkan menu atas: hanya ada **Status Pendaftaran**, **Profil**, **Keluar** | Terapis belum `approved` tidak mendapat menu portal; membuka `/portal-terapis/jadwal` pun dikembalikan ke halaman status |
| B5 | Sebut keamanan data | NIK disimpan **terenkripsi**, berkas di disk **privat** + **hash SHA-256** untuk cek integritas |

### C. Verifikasi Admin & Log Audit (3 menit) — Irfani + Ikhwan

Login `admin@pijatnetra.id` → otomatis masuk **Dasbor Admin**.

| # | Langkah | Hasil yang Diharapkan |
|:---:|:---|:---|
| C1 | Tab **Verifikasi Terapis** | Antrean berisi *Terapis Demo* dan *Terapis Budi Santoso* |
| C2 | Buka *Terapis Demo* → **Lihat File Berkas** | File terunduh (hanya admin yang bisa) |
| C3 | Isi alasan `Foto KTP buram, mohon unggah ulang.` → **Tolak (Reject)** → konfirmasi | Kembali ke antrean, *Terapis Demo* hilang dari daftar |
| C4 | Buka *Terapis Budi Santoso* → **Setujui (Approve)** | Kembali ke antrean, antrean kosong |
| C5 | Tab **Log Audit** | Tercatat `therapist.document_viewed`, `therapist.rejected`, `therapist.approved` lengkap dengan waktu & admin |
| C6 | (Jendela terapis) Klik **Status Pendaftaran** di menu | Status **Pendaftaran Ditolak** + alasan penolakan |

> Catatan: Budi adalah data seeder tanpa berkas, jadi bagian dokumennya kosong — itu normal. Untuk demo berkas selalu pakai *Terapis Demo* dari babak B.

### D. Panel Admin (2 menit) — Zahra

| # | Langkah | Hasil yang Diharapkan |
|:---:|:---|:---|
| D1 | Tab **Dasbor** | Metrik: total pengguna, terapis terverifikasi, terapis pending, transaksi (0 — pemesanan adalah Sprint 2) |
| D2 | Tab **Katalog Layanan** → ubah harga dasar salah satu layanan → simpan | Tersimpan |
| D3 | Tab **Komisi** → ubah persentase → simpan | Tersimpan |
| D4 | Tab **Riwayat Konfigurasi** | Perubahan D2 & D3 tercatat (nilai lama → baru) |

> ⚠️ Jangan naikkan harga dasar Pijat Tradisional di atas Rp125.000 atau Pijat Refleksi di atas Rp115.000 (tarif Ahmad tidak boleh di bawah harga dasar).

### E. Persiapan Terapis (3 menit) — Ikhwan + Rizaldy

Login `terapis.ahmad@pijatnetra.id` → otomatis masuk **Jadwal Kerja**.

| # | Langkah | Hasil yang Diharapkan |
|:---:|:---|:---|
| E1 | **Jam kerja mingguan** sudah terisi 08:00–17:00. Ubah satu hari, mis. **Minggu jadi libur**, atau ubah jam Sabtu jadi 09:00–13:00 → **Simpan jam kerja** | Slot waktu otomatis dibuat ulang: 60 menit + jeda 15 menit (08:00–09:00, 09:15–10:15, …); hari libur tanpa slot |
| E2 | Tekan salah satu slot *"Tersedia. Tekan untuk blokir"* | Berubah jadi *"Diblokir"* (tercatat di Log Audit sebagai `slot.blocked`) |
| E3 | Klik **Wilayah Layanan** di menu → tambah centang **Sukajadi** (biaya transport mis. 20000), **Coblong jangan dihapus** → **Simpan Wilayah** | Tersimpan |
| E4 | Klik **Tarif Layanan** di menu → coba isi tarif Pijat Tradisional **Rp50.000** → **Simpan Tarif**, lalu kembalikan ke **Rp125.000** → simpan | Rp50.000 ditolak (di bawah harga dasar), Rp125.000 tersimpan |

> Semua halaman portal terapis bisa dibuka dari menu atas: **Jadwal Kerja · Wilayah Layanan · Tarif Layanan · Profil · Keluar**.

### F. Pencarian Pelanggan & Profil Terapis (3 menit) — Aditya + Irfani + Rizaldy

Login `pelanggan.siti@pijatnetra.id` → otomatis masuk **Cari Terapis** (`/terapis`).

| # | Langkah | Hasil yang Diharapkan |
|:---:|:---|:---|
| F1 | Halaman **Cari Terapis** (menu) → filter kecamatan **Coblong**; tunjukkan juga tautan *Cari berdasarkan tanggal, jam, dan wilayah →* | *Terapis Ahmad Hidayat* muncul (hanya terapis `approved`) |
| F2 | Klik **Cari Jadwal** di menu → **Tanggal: BESOK**, **Jam: 08:30**, **Wilayah: Coblong** → **Cari** | *Terapis Ahmad* muncul di **Terapis tersedia** |
| F3 | Ulangi dengan **Jam: 22:00** | *Tidak ada terapis tersedia* + **Rekomendasi slot terdekat** |
| F4 | Klik **Cari Terapis** di menu → klik kartu Ahmad → halaman profil | Bio, rating, layanan & tarif, ulasan, dan bagian **Jadwal Tersedia** (7 hari ke depan; slot yang diblokir di E2 tidak tampil) |
| F5 | Tekan **Pesan Sekarang** | Melompat ke bagian **Jadwal Tersedia** |
| F6 | Tunjukkan menu atas pelanggan | Hanya **Cari Terapis · Cari Jadwal · Profil · Keluar** — tidak ada **Dasbor Admin** maupun menu portal terapis |

> ⚠️ **Selalu pakai tanggal BESOK di `/cari-terapis`.** Aplikasi masih memakai zona waktu UTC (7 jam di belakang WIB), jadi slot pagi hari ini masih dianggap tersedia.

### Penutup (1 menit) — Rizky
- Sprint Goal Sprint 1 tercapai.
- Sprint 2: formulir pemesanan + penguncian slot (`booked`), portal pesanan masuk terapis, pelacakan pesanan pelanggan, saldo terapis, pemantauan pesanan admin, ulasan.
- Retrospektif: checklist harus sesuai AC yang teruji; setiap rute baru wajib dicek middleware-nya saat review.

---

## 4. Mengulang Gladi

Email `demo.terapis@pijatnetra.id` hanya bisa didaftarkan sekali. Sebelum gladi berikutnya (dan **sekali lagi tepat sebelum presentasi**), reset data:

```bash
php artisan migrate:fresh --seed
```

---

## 5. Rencana Cadangan

| Masalah | Solusi |
|:---|:---|
| Halaman tanpa gaya / error *Vite manifest* | `npm run build`, lalu muat ulang |
| Menu tidak muncul / tampilan lama | `git pull origin sprint-1-review` (pastikan PR #35 sudah ada), lalu `npm run build` |
| Ahmad tidak muncul di pencarian | Data lama: `git pull origin sprint-1-review` lalu `php artisan migrate:fresh --seed`. Pastikan di babak E wilayah **Coblong** & tarif tidak dihapus |
| `/cari-terapis` kosong | Pakai tanggal **besok** dan jam di dalam slot (mis. 08:30) |
| Login terkunci "Terlalu banyak percobaan" | Tunggu ± 1 menit atau pakai akun lain |
| Upload berkas gagal | File harus PDF/JPG/PNG dan < 5 MB |
| Data berantakan | `php artisan migrate:fresh --seed`, lalu ulangi dari babak B |
| Laptop demo bermasalah | Siapkan laptop kedua yang sudah menjalankan langkah persiapan di Bagian 1 |

---

## 6. Hal yang Diketahui (jawaban jika ditanya)

- **"Bagaimana kalau orang mengetik alamat halaman admin langsung?"** Baru di sini boleh ketik URL, untuk membuktikan keamanan:
  - Sebagai tamu, ketik `127.0.0.1:8000/admin` → diarahkan ke halaman **Masuk**.
  - Sebagai pelanggan, ketik `127.0.0.1:8000/admin` → **403 Akses ditolak**.
  - Sebagai terapis *pending*, ketik `127.0.0.1:8000/portal-terapis/jadwal` → dikembalikan ke **Status Pendaftaran**.

- **Kenapa belum bisa memesan?** Pemesanan adalah lingkup Sprint 2; Sprint 1 membangun fondasi. Tombol *Pesan Sekarang* saat ini mengarah ke jadwal tersedia sesuai AC PBI 7.
- **Berkas terunduh, bukan dipratinjau** — perbaikan kecil yang dicatat untuk Sprint 2.
- **Zona waktu UTC** — akan diubah ke `Asia/Jakarta` di Sprint 2.
- **Semua fitur dapat dicapai dari menu** sesuai peran — sudah diuji otomatis dengan menelusuri seluruh tautan untuk tiap peran (tamu, pelanggan, terapis approved/pending, admin): tidak ada tautan rusak dan setiap halaman memiliki menu.
