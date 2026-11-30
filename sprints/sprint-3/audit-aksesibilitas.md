# Audit Aksesibilitas Pembaca Layar — Portal Terapis (PBI 32)

> **PJ:** Rizky · **Basis:** `sprint-3-review` setelah PR #58–#65 di-merge · **Tanggal:** 30 November 2026

## Cakupan

| Halaman | Rute |
|:---|:---|
| Jadwal & slot waktu | `/portal-terapis/jadwal` |
| Pesanan masuk | `/portal-terapis/pesanan` |
| Pendapatan | `/portal-terapis/pendapatan` |
| Tarik saldo | `/portal-terapis/tarik-saldo` |
| Ulasan saya | `/portal-terapis/ulasan` |
| Wilayah layanan | `/portal-terapis/wilayah` |
| Tarif layanan | `/portal-terapis/tarif` |
| Notifikasi | `/portal-terapis/notifikasi` |

## Cara audit

1. **Pemeriksaan otomatis** (`tests/Feature/Therapist/TherapistPageAccessibilityTest.php`). Setiap halaman dirender dengan data lengkap (pesanan di semua bagian, ulasan, penarikan). Test memeriksa:
   - setiap `input`/`select`/`textarea` punya label (`<label for>`, label pembungkus, `aria-label`, atau `aria-labelledby`);
   - setiap tautan dan tombol punya nama yang terbaca;
   - semua gambar punya `alt`;
   - halaman punya tepat satu `h1` dan satu landmark `main`;
   - pesan sukses memakai `role="status"` dan pesan galat memakai `role="alert"`.
2. **Tinjauan kode** setiap view: urutan heading, `tabindex` positif, tabel (`caption`, `th scope`), fieldset/legend, dan keterkaitan pesan galat (`aria-invalid`, `aria-describedby`).
3. **Uji manual TalkBack/NVDA**: *belum dilakukan.* Perlu dicoba di perangkat sebelum Sprint Review 3 (lihat daftar periksa di bawah).

## Temuan dan perbaikan

| # | Halaman | Temuan | Dampak bagi pembaca layar | Status |
|:---|:---|:---|:---|:---|
| A1 | Semua (layout) | Pesan sukses dan status memakai `role="alert"` | Pesan biasa dibacakan sebagai peringatan dan memotong ucapan yang sedang berjalan | ✅ Diperbaiki: `role="status"`; galat tetap `role="alert"` |
| A2 | Tarif, Wilayah | Pesan "berhasil disimpan" tampil dua kali (di layout dan di halaman) | Pesan dibacakan dua kali | ✅ Diperbaiki: salinan di halaman dihapus |
| A3 | Tarif, Wilayah | Ada `<main>` di dalam `<main>` milik layout | Dua landmark "utama"; lompat ke konten utama jadi membingungkan | ✅ Diperbaiki: diganti `<div>` |
| A4 | Pesanan | Kartu "Menunggu persetujuan" memakai `h2` di bawah judul bagian `h2` | Struktur heading datar; kartu terbaca setara dengan judul bagian | ✅ Diperbaiki: `h3` |
| A5 | Semua (layout) | Label peran di lencana profil berbahasa Inggris (`therapist`) | Kecil: terbaca dalam bahasa campur | Diserahkan ke pemilik layout (kosmetik) |

Hal yang sudah baik dan dipertahankan:
- Tautan "Lewati ke konten utama", `aria-current="page"` di menu, dan lonceng notifikasi dengan jumlah belum dibaca di `aria-label`.
- Jadwal: tiap hari memakai `fieldset`/`legend`; tombol slot menyebut jam dan aksinya ("10:00 sampai 11:00: Tersedia. Tekan untuk blokir").
- Pendapatan: tabel punya `caption`, `th scope="col"`, dan `th scope="row"`.
- Tarik saldo: field galat memakai `aria-invalid` dan `aria-describedby` ke pesan galatnya.
- Pesanan: tombol aksi menyebut nomor pesanan ("Terima pesanan PN-…"), dan setiap kartu memakai `aria-labelledby`.

## Standar untuk PR berikutnya

Halaman terapis baru wajib ditambahkan ke `TherapistPageAccessibilityTest::pages()` (DoD Sprint 3: kontrol baru berlabel).

## Daftar periksa uji manual (TalkBack / NVDA)

- [ ] Login sebagai terapis; tekan Tab sekali: "Lewati ke konten utama" terbaca dan berfungsi.
- [ ] Pesanan: navigasi per heading (H) mengikuti urutan bagian → kartu; tombol Terima/Tolak menyebut nomor pesanan.
- [ ] Pesanan: filter (R4) mengumumkan jumlah hasil, dan filter aktif terbaca "halaman saat ini".
- [ ] Jadwal: blokir/buka satu slot; pesan sukses dibacakan sekali tanpa memotong.
- [ ] Tarik saldo: kirim formulir kosong; galat dibacakan dan fokus bisa pindah ke field yang salah.
- [ ] Pendapatan: navigasi tabel (Ctrl+Alt+panah di NVDA) membacakan judul kolom.
