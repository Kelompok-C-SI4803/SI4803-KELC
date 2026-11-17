# Perencanaan Sprint 2 (Draf untuk Sprint 2 Planning)

> **Proyek:** PijatNetra · **Kelompok:** A-C (SI-48-03) · **Basis kode:** `main` @ `d68d371` (Sprint 1 disetujui & di-merge)
> **Acuan:** kolom *Sprint = 2* pada `Docs/Week 5 - Finalisasi Product Backlog.xlsx` (Final Product Backlog v3) dan [`audit-kode-sprint-1.md`](audit-kode-sprint-1.md).

---

## 🎯 1. Sprint Goal

**Satu pesanan bisa berjalan dari awal sampai selesai:** pelanggan memesan slot dan membayar DP, terapis menerima, datang, memulai dan menyelesaikan sesi, pelanggan melunasi, dan uang dibagi otomatis antara platform dan terapis.

```
Pelanggan pesan + DP ─► Terapis terima ─► Tiba di lokasi ─► Start (dikonfirmasi pelanggan)
  [PBI 11, 12]           [PBI 13]          [PBI 19]          [PBI 23]
        │
        └─► batal ≤ H-2 [PBI 14]           End (dikonfirmasi) ─► Pelunasan + bagi komisi
                                             [PBI 24]              [PBI 26]
                          Notifikasi ke terapis di setiap langkah [PBI 22]
```

Alur status memakai enum yang sudah ada di tabel `orders`:
`pending_approval → confirmed → therapist_arrived → in_progress → completed`, plus `cancelled_by_customer`.

---

## 🔧 2. Hari 1–3: Bereskan Fondasi Dulu

Fitur pemesanan dibangun di atas slot, pencarian, dan data kesehatan. Empat temuan audit ini harus selesai **sebelum** PR pemesanan di-merge (rincian di [`audit-kode-sprint-1.md`](audit-kode-sprint-1.md)):

| # Audit | Perbaikan | PJ | Jam |
|:---|:---|:---|:---|
| 1, 2 | Indeks unik `time_slots` + `insertOrIgnore`; perintah harian `slots:generate` | Ikhwan | 4 |
| 3 | Cast `encrypted` untuk data kesehatan pelanggan | Ayya | 3 |
| 4 | Satu scope `listable()` untuk `/terapis` dan `/cari-terapis` | Irfani | 3 |
| 5, 6 | Login tidak membocorkan akun nonaktif; sesi akun nonaktif diputus | Rizky | 3 |

Temuan lain (7–13) dikerjakan pemilik modulnya di sela PBI (lihat tabel 3).

---

## ⚖️ 3. Pembagian Tugas

| No | Anggota | Tugas Sprint 2 | Jam |
|:---|:---|:---|:---|
| 1 | **Rizky Saputra Al Amir** | **PBI 19** Terapis menandai "sudah tiba" + halaman "Pesanan Saya" (status timeline) · **PBI 22** Notifikasi terapis · Audit 5, 6 | **23** |
| 2 | **Ayya Fitriana Nafik** | **PBI 12** Uang muka (DP) · Audit 3, 9 | **16** (+ cadangan PBI 15) |
| 3 | **Irfani Zahra** | **PBI 14** Pembatalan pelanggan maks. H-2 · Audit 4, 8 | **17** (+ cadangan PBI 15) |
| 4 | **Zahra Daniah** | **PBI 26** Pelunasan + pembagian komisi otomatis | **20** |
| 5 | **Muhammad Aditya Wildan** | **PBI 23** Start sesi · **PBI 24** End sesi | **24** |
| 6 | **Ikhwan Nur Hidayat** | **PBI 13** Terapis terima/tolak pesanan · Audit 1, 2, 10, 11 | **20** |
| 7 | **Rizaldy Ramadhan** | **PBI 11** Formulir pemesanan + kunci slot · Audit 7, 12, 13 | **19** |
| | **Total** | 9 PBI + 13 temuan audit | **139** |

**PBI 15 (jadwal ulang, 12 jam, prioritas 5)** menjadi *stretch goal*: diambil oleh Ayya atau Irfani bila selesai lebih dulu. Jika tidak terkejar, pindah ke Sprint 3. Alasannya: PBI 23/24 (prioritas 2) lebih penting untuk alur end-to-end daripada jadwal ulang, dan total 151 jam terlalu berat bila semua dipaksakan.

---

## 📋 4. Rincian PBI & Kriteria Penerimaan

### PBI 11 — Formulir Pemesanan *(Rizaldy, 16 jam, prioritas 1)*
- **AC1:** Tombol "Pesan Sekarang" di profil terapis membuka formulir: layanan + durasi (dari tarif terapis), tanggal & slot `available`, alamat, catatan keluhan.
- **AC2:** Slot berubah `available → booked` di dalam **satu transaksi DB** dengan `lockForUpdate()`. Dua pelanggan yang memesan slot sama bersamaan: satu berhasil, satu mendapat pesan "slot sudah diambil".
- **AC3:** `Order` tersimpan dengan `order_number` unik, `total_amount = tarif + biaya transport wilayah`, status `pending_approval`.
- **Test wajib:** pemesanan ganda pada slot yang sama ditolak.

### PBI 12 — Uang Muka *(Ayya, 12 jam, prioritas 1)*
- **AC1:** Ringkasan pesanan menampilkan DP (persentase dari `PlatformSetting`, default 30%) dan sisa pembayaran.
- **AC2:** Pembayaran DP disimulasikan (tanpa gateway nyata): membuat `Transaction` tipe `down_payment`, status `settled`.
- **AC3:** `down_payment_amount + remaining_amount = total_amount`, dibulatkan ke rupiah (tanpa sen).
- **Catatan:** catatan keluhan kesehatan disimpan terenkripsi (audit 3).

### PBI 13 — Terapis Terima/Tolak *(Ikhwan, 12 jam, prioritas 2)*
- **AC1:** Halaman `/portal-terapis/pesanan` menampilkan pesanan masuk milik terapis itu saja.
- **AC2:** Terima → `confirmed`. Tolak (alasan wajib) → `cancelled_by_therapist`, slot kembali `available`, DP dikembalikan penuh (`Transaction` tipe `refund`).
- **AC3:** Hanya pesanan berstatus `pending_approval` yang bisa diproses; semua aksi tercatat di `audit_logs`.

### PBI 14 — Pembatalan oleh Pelanggan *(Irfani, 12 jam, prioritas 5)*
- **AC1:** Pelanggan bisa membatalkan pesanan `pending_approval`/`confirmed` paling lambat **2 hari** sebelum jadwal; DP dikembalikan penuh.
- **AC2:** Kurang dari 2 hari: tombol batal tidak tersedia, dengan penjelasan kebijakan. (Kompensasi terapis = PBI 16, Sprint 3.)
- **AC3:** Slot kembali `available`; batas waktu dihitung dengan zona waktu `Asia/Jakarta`.

### PBI 19 — Terapis Tiba di Lokasi *(Rizky, 12 jam, prioritas 4)*
- **AC1:** Terapis menekan "Saya sudah tiba" pada pesanan `confirmed` di hari-H → `therapist_arrived`.
- **AC2:** Pelanggan melihat perubahan status di halaman "Pesanan Saya" (timeline: menunggu → dikonfirmasi → tiba → berlangsung → selesai/dibatalkan).
- **AC3:** Menu "Pesanan Saya" ada di navigasi pelanggan.

### PBI 22 — Notifikasi Terapis *(Rizky, 8 jam, prioritas 3)*
- **AC1:** Terapis menerima notifikasi (Laravel Notification, kanal `database`) untuk pesanan baru, pembatalan, dan pengingat H-1.
- **AC2:** Ikon lonceng dengan jumlah belum dibaca di navigasi terapis, terbaca pembaca layar (`aria-label`).
- **AC3:** Pengingat H-1 dijalankan oleh scheduler harian.

### PBI 23 — Start Sesi *(Aditya, 12 jam, prioritas 2)*
- **AC1:** Terapis menekan "Mulai" pada pesanan `therapist_arrived`; pelanggan mengonfirmasi → `in_progress`, `started_at` terisi.
- **AC2:** Tanpa konfirmasi pelanggan, status tidak berubah.

### PBI 24 — End Sesi *(Aditya, 12 jam, prioritas 2)*
- **AC1:** Terapis menekan "Selesai" pada pesanan `in_progress`; pelanggan mengonfirmasi → menunggu pelunasan, `completed_at` terisi.
- **AC2:** Bila pelanggan tidak mengonfirmasi dalam batas waktu (usulan: 30 menit), sistem mengonfirmasi otomatis lewat scheduler.

### PBI 26 — Pelunasan & Pembagian Komisi *(Zahra, 20 jam, prioritas 1)*
- **AC1:** Pelanggan melunasi sisa pembayaran (metode `qris`/`bank_transfer`/`e_wallet`, disimulasikan) → `Transaction` tipe `final_payment`, pesanan `completed`.
- **AC2:** `platform_commission = total × komisi%` (dari `PlatformSetting` saat pesanan dibuat), `therapist_earning = total − komisi`; `therapist_profiles.balance` bertambah **dalam transaksi yang sama**.
- **AC3:** Kartu pendapatan di dasbor admin langsung menampilkan angka ini.
- **Test wajib:** komisi 12,5% dari Rp 150.000 = Rp 18.750; saldo terapis bertambah tepat sekali walau tombol bayar ditekan dua kali.

---

## 🔗 5. Kerja Paralel Tanpa Jalur Kritis (2 Minggu, per 3 Hari)

Tidak ada PBI yang menunggu PBI lain. Syaratnya satu **kontrak bersama di hari 1 (±4 jam, Ikhwan + Rizaldy)**:
- Model `Order` dengan method transisi yang mengecek status asal: `confirm()`, `markArrived()`, `start()`, `finish()`, `cancel()`. Status pesanan **hanya** diubah lewat method ini.
- `OrderFactory` dengan state untuk tiap status (`pending()`, `confirmed()`, `arrived()`, `inProgress()`), plus seeder pesanan contoh di setiap status.

Setelah itu tiap PBI menguji dengan pesanan dari factory pada status yang ia butuhkan. Contoh: PBI 23 memakai `Order::factory()->arrived()` tanpa menunggu tombol "tiba" dari PBI 19. Penyambungan antar-PBI dicek bersama di hari 10–12.

| Hari | Kegiatan |
|:---|:---|
| 1–3 | Kontrak `Order` + factory; perbaikan audit 1–6; semua mulai PBI masing-masing |
| 4–6 | Semua PBI dikerjakan paralel; PR kecil, review harian |
| 7–9 | Semua PBI selesai + test; audit 7–13; stretch PBI 15 |
| 10–12 | Merge ke `sprint-2-review`, uji end-to-end alur pesanan |
| 13–14 | Perbaikan akhir, gladi & Sprint Review 2 |

File yang disentuh banyak orang (`routes/web.php`, navigasi): tiap PBI menambah rute di blok komentarnya sendiri agar konflik merge kecil.

---

## 🏁 6. Definition of Done Sprint 2

- AC teruji oleh feature test (bukan sekadar checklist dicentang); `php artisan test` hijau.
- Setiap rute baru memakai `auth` + `role:` yang tepat; reviewer PR wajib mengeceknya.
- Setiap perubahan uang dan status pesanan berada di `DB::transaction` dan tercatat di `audit_logs`.
- View memakai `layouts.app` / `layouts.admin`, tanpa Tailwind CDN; kontrol berlabel untuk pembaca layar.
- `vendor/bin/pint --dirty` dijalankan; PR ke branch `sprint-2-review`, lalu ke `main` setelah disetujui ProsperousJoy.

---

## 📦 7. Ditunda ke Sprint 3

PBI 4 (nonaktifkan akun & moderasi ulasan), 16–18 (kompensasi & no-show), 20 (terapis batal darurat), 21 (poin rewards), 25 (pengantar pihak ketiga), 27–29 (tarik saldo, riwayat pendapatan, laporan admin), 30–31 (ulasan), 32 (aksesibilitas menyeluruh), dan PBI 15 bila stretch goal tidak terkejar.
