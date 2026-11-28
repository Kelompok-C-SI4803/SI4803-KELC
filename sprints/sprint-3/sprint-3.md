# Perencanaan Sprint 3 (Draf untuk Sprint 3 Planning)

> **Proyek:** PijatNetra · **Kelompok:** A-C (SI-48-03) · **Basis kode:** `sprint-2-review` @ `7662512` (PR #52 dan #53 sudah di-merge, 271 test hijau)
> **Acuan:** kolom *Sprint = 3* pada `Docs/Week 5 - Finalisasi Product Backlog.xlsx` (Final Product Backlog v3), carry-over PBI 15 dari [`../sprint-2/sprint-2.md`](../sprint-2/sprint-2.md), dan masukan Sprint Review 2.

---

## 🎯 1. Sprint Goal

**Pesanan yang tidak berjalan mulus tetap adil bagi semua pihak, dan uang serta ulasan terlihat jelas setelah sesi.** Pelanggan bisa menjadwalkan ulang atau batal, terapis mendapat kompensasi bila pelanggan batal mendadak atau tidak ada di lokasi, terapis bisa batal darurat, pelanggan memberi ulasan, terapis melihat riwayat dan menarik saldo, dan admin memantau semuanya.

```
              ┌─ Jadwal ulang ≤ H-2 [15] ─────────────┐
Pesanan aktif ├─ Pelanggan batal mendadak → kompensasi [16]
              ├─ Pelanggan tidak ada → lapor [18] → kompensasi [17]
              └─ Terapis batal darurat → DP kembali penuh [20] (poin dipotong [21], stretch)

Sesi selesai ─► Ulasan [30] ─► Terapis lihat ulasan [31] ─► Admin moderasi [4]
             └► Riwayat pendapatan [28] ─► Tarik saldo [27] ─► Laporan admin [29]

Sepanjang sprint: aksesibilitas pembaca layar [32] + masukan Sprint Review 2
```

---

## 🗣️ 2. Masukan Sprint Review 2

| # | Masukan | Masuk ke | PJ | Jam |
|:---|:---|:---|:---|:---|
| R1 | Posisi pelanggan disimpan dulu, jadi tidak perlu set lokasi lagi saat memesan | Profil pelanggan + formulir pesanan | Rizky | 6 |
| R2 | Setelah filter pencarian, slot waktu bisa langsung dipilih | Hasil `/cari-terapis` → formulir pesanan | Rizaldy | 6 |
| R3 | Sandbox payment (bukan simulasi) | DP (PBI 12) + pelunasan (PBI 26) | Ayya | 12 |
| R4 | Filter pesanan di dasbor terapis: hari ini, besok, belum di-approve, ditolak | `/portal-terapis/pesanan` | Rizky | 4 |
| R5 | Tabel pesanan di dasbor admin | Dasbor admin | Ikhwan | 4 |
| R6 | Review berikutnya bahas sisa Sprint 2 bagian Wildan | Wildan cek ulang AC PBI 23/24 hari 1 | Wildan | — |
| R7 | Kerjakan Sprint 3 dulu, refactoring belakangan | Refactoring hanya di hari 13–14 bila sempat | Semua | — |

---

## ⚖️ 3. Pembagian Tugas

Setiap anggota melanjutkan area yang ia pegang di Sprint 2, supaya tidak perlu mempelajari kode orang lain dari awal.

| No | Anggota | Tugas Sprint 3 | Jam |
|:---|:---|:---|:---|
| 1 | **Rizky Saputra Al Amir** | **PBI 32** Audit aksesibilitas pembaca layar · **R1** Lokasi pelanggan tersimpan · **R4** Filter pesanan terapis | **22** |
| 2 | **Ayya Fitriana Nafik** | **R3** Sandbox payment (DP + pelunasan) · **PBI 20** Terapis batal darurat | **20** |
| 3 | **Irfani Zahra** | **PBI 15** Jadwal ulang maks. H-2 · **PBI 16** Kompensasi saat pelanggan batal mendadak | **24** |
| 4 | **Zahra Daniah** | **PBI 28** Riwayat layanan & pendapatan terapis · **PBI 27** Tarik saldo | **24** |
| 5 | **Muhammad Aditya Wildan** | **PBI 18** Lapor pelanggan tidak ada · **PBI 17** Kompensasi no-show · cek sisa PBI 23/24 | **24** |
| 6 | **Ikhwan Nur Hidayat** | **PBI 4** Nonaktifkan akun & moderasi ulasan · **PBI 29** Laporan transaksi + ekspor · **R5** Tabel pesanan admin | **24** |
| 7 | **Rizaldy Ramadhan** | **PBI 30** Rating & ulasan · **PBI 31** Terapis lihat ulasan · **R2** Pilih slot langsung dari hasil filter | **26** |
| | **Total** | 12 PBI + 5 masukan review | **164** |

**Stretch goal** (diambil siapa pun yang selesai lebih dulu, utamakan Ayya):
- **PBI 21** Pemotongan poin reward saat terapis membatalkan (12 jam, prioritas 9). Kolom `therapist_profiles.reward_points` sudah ada.
- **PBI 25** Pesan ojek pihak ketiga + bagikan posisi (16 jam, prioritas 10). Gojek/Grab tidak menyediakan API publik untuk memesan, jadi usulan ke PO: cukup tombol "bagikan posisi saya" (tautan peta) + tautan buka aplikasi ojek. Perlu persetujuan PO.

---

## 📋 4. Rincian PBI & Kriteria Penerimaan

### PBI 15 — Jadwal Ulang *(Irfani, 12 jam, prioritas 5)*
- **AC1:** Pelanggan bisa memindahkan pesanan `pending_approval`/`confirmed` ke slot `available` lain milik terapis yang sama, paling lambat **2 hari** sebelum jadwal (`Order::cancellationDeadline()` dipakai ulang).
- **AC2:** Slot lama kembali `available` dan slot baru menjadi `booked` dalam **satu transaksi** dengan `lockForUpdate()`. DP tidak berubah.
- **AC3:** Terapis menerima notifikasi jadwal ulang (memakai kanal notifikasi PBI 22); tercatat di `audit_logs`.

### PBI 16 — Kompensasi Pembatalan Mendadak *(Irfani, 12 jam, prioritas 6)*
- **AC1:** Pelanggan yang membatalkan antara H-2 dan H-1 tetap bisa batal, dengan peringatan bahwa sebagian DP menjadi kompensasi terapis. Di bawah H-1 tombol batal tidak tersedia.
- **AC2:** Persentase kompensasi diambil dari `PlatformSetting` (usulan 50% DP). Dibuat `Transaction` tipe `cancellation_compensation` untuk terapis, `refund` untuk sisanya, dan `therapist_profiles.balance` bertambah, semuanya dalam satu transaksi DB.
- **Pertanyaan ke PO:** PBI 14 menetapkan batas batal H-2. Apakah pembatalan H-2 sampai H-1 boleh dengan kompensasi?

### PBI 17 — Kompensasi Pelanggan Tidak Ada *(Wildan, 12 jam, prioritas 6)*
- **AC1:** Setelah laporan no-show PBI 18 diterima, pesanan menjadi `customer_no_show` dan DP masuk penuh ke terapis (dipotong komisi platform) sebagai `cancellation_compensation`.
- **AC2:** Pelanggan diberi waktu konfirmasi (usulan 15 menit) untuk membantah lewat tombol "Saya ada di lokasi". Tanpa bantahan, scheduler menyelesaikan kompensasi otomatis (pola sama dengan `orders:auto-confirm-end`).

### PBI 18 — Lapor Pelanggan Tidak Ada *(Wildan, 12 jam, prioritas 6)*
- **AC1:** Pada pesanan `therapist_arrived`, terapis bisa menekan "Pelanggan tidak ada di lokasi" paling cepat 15 menit setelah jadwal mulai, dengan keterangan wajib.
- **AC2:** Laporan tersimpan sebagai bukti (waktu lapor, keterangan) dan tercatat di `audit_logs`; pelanggan mendapat notifikasi.

### PBI 20 — Terapis Batal Darurat *(Ayya, 8 jam, prioritas 6)*
- **AC1:** Terapis bisa membatalkan pesanan `confirmed` dengan alasan wajib → `cancelled_by_therapist`, slot kembali `available`.
- **AC2:** DP pelanggan dikembalikan **penuh** (`Transaction` tipe `refund`), dalam satu transaksi DB dengan perubahan status.

### PBI 27 — Tarik Saldo *(Zahra, 12 jam, prioritas 4)*
- **AC1:** Terapis mengajukan penarikan ≤ saldo ke dompet digital (nomor e-wallet terenkripsi) → `Transaction` tipe `withdrawal`, status `pending`, saldo langsung dikurangi.
- **AC2:** Saldo dikurangi dengan `lockForUpdate()`; dua pengajuan bersamaan tidak boleh membuat saldo negatif.
- **Test wajib:** saldo Rp 100.000, dua penarikan Rp 80.000 bersamaan → satu gagal.

### PBI 28 — Riwayat Layanan & Pendapatan *(Zahra, 12 jam, prioritas 7)*
- **AC1:** Halaman `/portal-terapis/pendapatan` menampilkan pesanan selesai dengan total, komisi, dan pendapatan bersih, bisa disaring per bulan.
- **AC2:** Ringkasan saldo saat ini, total pendapatan bulan ini, dan riwayat penarikan.

### PBI 29 — Laporan Transaksi Admin *(Ikhwan, 12 jam, prioritas 7)*
- **AC1:** Admin melihat daftar transaksi (filter tanggal, tipe, status) dengan total pendapatan platform.
- **AC2:** Ekspor ke CSV (tanpa dependency baru, memakai `response()->streamDownload`).

### PBI 4 — Nonaktifkan Akun & Moderasi Ulasan *(Ikhwan, 8 jam, prioritas 7)*
- **AC1:** Admin bisa menonaktifkan/mengaktifkan akun pelanggan dan terapis (`users.is_active`). Akun nonaktif langsung keluar (middleware `EnsureUserIsActive` sudah ada).
- **AC2:** Admin bisa menyembunyikan ulasan (`reviews.is_visible = false`, `is_moderated = true`). Ulasan tersembunyi tidak tampil di profil terapis. Semua aksi tercatat di `audit_logs`.

### PBI 30 — Rating & Ulasan *(Rizaldy, 12 jam, prioritas 5)*
- **AC1:** Setelah pesanan `completed`, pelanggan bisa memberi rating 1–5 dan komentar, sekali per pesanan (`reviews.order_id` sudah unik).
- **AC2:** `therapist_profiles` rata-rata rating diperbarui; ulasan tampil di profil terapis.
- **AC3:** Pilihan bintang memakai radio button berlabel, bukan ikon yang hanya bisa diklik.

### PBI 31 — Terapis Lihat Ulasan *(Rizaldy, 8 jam, prioritas 8)*
- **AC1:** Halaman `/portal-terapis/ulasan` menampilkan ulasan milik terapis itu (yang tidak disembunyikan admin) dan rata-rata ratingnya.

### PBI 32 — Aksesibilitas Pembaca Layar *(Rizky, 12 jam, prioritas 3)*
- **AC1:** Audit semua halaman terapis (jadwal, pesanan, pendapatan, ulasan) dengan TalkBack/NVDA: setiap kontrol berlabel, urutan fokus logis, pesan status memakai `role="status"`/`role="alert"`.
- **AC2:** Temuan dicatat di `sprints/sprint-3/audit-aksesibilitas.md` dan diperbaiki, atau diserahkan ke pemilik halaman.
- **AC3:** Satu feature test per halaman terapis memastikan label kontrol utama ada.

### R3 — Sandbox Payment *(Ayya, 12 jam)*
- **AC1:** DP dan pelunasan diarahkan ke payment gateway mode sandbox (usulan: Midtrans Snap sandbox). Status `Transaction` berubah `pending → settled` lewat webhook, bukan tombol.
- **AC2:** Webhook memverifikasi signature; kunci sandbox ada di `.env`, tidak di-commit.
- **AC3:** Simulasi lama tetap jalan di test (gateway di-*fake*), jadi `php artisan test` tidak memanggil internet.
- **Perlu persetujuan:** menambah dependency (`midtrans/midtrans-php`) dan akun sandbox.

---

## 🔗 5. Kerja Paralel (2 Minggu, per 3 Hari)

Sebagian besar kolom yang dibutuhkan **sudah ada** di skema: `transactions.type` sudah punya `cancellation_compensation` dan `withdrawal`, status `cancelled_by_therapist` dan `customer_no_show` sudah ada di enum `orders.status`, `therapist_profiles.reward_points` sudah ada, dan tabel `reviews` sudah punya `is_visible` dan `is_moderated`.

Kontrak bersama di **hari 1 (±3 jam, Irfani + Wildan)**:
- `Order`: method transisi `cancelByTherapist($alasan)` dan `markNoShow($keterangan)` + entri di `Order::TRANSITIONS`.
- `OrderFactory`: state `cancelledByTherapist()`, `noShow()`; `ReviewFactory` baru untuk PBI 4, 30, 31.
- Satu helper `TherapistWallet::credit()` / `debit()` (saldo + `Transaction` + audit dalam satu transaksi), dipakai PBI 16, 17, 27.

| Hari | Kegiatan |
|:---|:---|
| 1–3 | Kontrak bersama; Wildan cek sisa PBI 23/24; semua mulai PBI masing-masing |
| 4–6 | Semua PBI dikerjakan paralel; PR kecil, review harian |
| 7–9 | Semua PBI selesai + test; masukan review R1–R5; stretch PBI 21/25 |
| 10–12 | Merge ke `sprint-3-review`, uji alur batal/no-show/ulasan/tarik saldo |
| 13–14 | Perbaikan akhir, refactoring bila sempat, gladi & Sprint Review 3 |

File yang disentuh banyak orang (`routes/web.php`, navigasi, `Order.php`): tiap PBI menambah kode di blok komentarnya sendiri.

---

## 🏁 6. Definition of Done Sprint 3

- AC teruji oleh feature test; `php artisan test` hijau.
- Setiap rute baru memakai `auth` + `role:` yang tepat dan cek kepemilikan pesanan.
- Setiap perubahan uang (kompensasi, refund, penarikan) berada di `DB::transaction` dengan `lockForUpdate()` dan tercatat di `audit_logs`.
- Kontrol baru berlabel untuk pembaca layar (PBI 32 jadi standar semua PR).
- **Setiap anggota membuat PR dari akunnya sendiri** untuk PBI-nya; reviewer adalah anggota lain.
- `vendor/bin/pint --dirty` dijalankan; PR ke branch `sprint-3-review`.

---

## ❓ 7. Pertanyaan untuk PO di Sprint Planning

1. PBI 16: apakah pembatalan H-2 sampai H-1 boleh dengan kompensasi (bertentangan dengan batas H-2 di PBI 14)?
2. PBI 24: backlog menyebut tutup otomatis **H+3 jam**, implementasi Sprint 2 memakai 30 menit (bisa diatur lewat `PlatformSetting`). Mana yang dipakai?
3. PBI 25: cukup "bagikan posisi + buka aplikasi ojek", karena tidak ada API publik pemesanan ojek?
4. R3: gateway sandbox mana yang dipakai (Midtrans/Xendit)?
