# Audit Kode Akhir Sprint 1

> **Tanggal:** 17 November 2026 · **Basis:** `main` @ `d68d371` (merge `sprint-1-review`) · **Test:** 148 lolos, 488 assertion
> **Beban yang diasumsikan:** aplikasi web tugas kuliah, puluhan pengguna bersamaan. Mulai Sprint 2 ada pemesanan dan uang, jadi celah "dua permintaan bersamaan" mulai berarti.

**Apa yang dilakukan repo ini:** PijatNetra, aplikasi Laravel untuk memesan terapis pijat tunanetra. Sprint 1 membangun login/registrasi, verifikasi berkas terapis oleh admin, pencarian terapis, jadwal + slot waktu, tarif & wilayah, dasbor admin, dan log audit.

---

## Wajib diperbaiki (sebelum fitur pemesanan dibangun)

1. **Slot waktu bisa dobel** (`app/Services/TimeSlotGenerator.php`, migrasi `time_slots`)
   - **Apa ini:** Generator membuat slot 14 hari ke depan. Ia dipanggil setiap kali terapis membuka halaman jadwal (request GET).
   - **Masalah:** Tabel `time_slots` tidak punya indeks unik. Dua tab terbuka bersamaan sama-sama membaca "belum ada slot", lalu sama-sama menyisipkan. Hasilnya slot 09:00 muncul dua kali, dan nanti bisa dipesan dua pelanggan.
   - **Perbaikan:** Tambah `unique(['therapist_profile_id','slot_date','start_time'])` dan ganti `TimeSlot::insert` dengan `insertOrIgnore`.
   - **Jika dilewati:** Double booking di Sprint 2.

2. **Slot hanya dibuat saat terapis membuka halaman jadwal** (`TherapistScheduleController::index`)
   - **Apa ini:** Pelanggan mencari slot di `/cari-terapis` dan halaman profil terapis.
   - **Masalah:** Jika terapis tidak membuka portal selama 14 hari, slotnya habis dan ia hilang dari pencarian, padahal jam kerjanya tetap.
   - **Perbaikan:** Perintah artisan harian (`slots:generate`) di `routes/console.php` lewat `Schedule::command(...)->daily()`. Panggilan di GET boleh tetap ada.
   - **Jika dilewati:** Terapis aktif "menghilang" dari pencarian dan pemesanan.

3. **Data kesehatan pelanggan disimpan polos** (`app/Models/CustomerHealthRecord.php`)
   - **Apa ini:** Tabel untuk keluhan, catatan medis, dan kontraindikasi pelanggan.
   - **Masalah:** Kebutuhan non-fungsional mewajibkan enkripsi data kesehatan. `nik` sudah `encrypted`, tetapi `medical_notes`, `focus_areas`, `contraindications` belum. Formulir pemesanan Sprint 2 akan mulai mengisinya.
   - **Perbaikan:** Cast `encrypted` untuk ketiga kolom, ubah tipe kolom ke `text`. Lakukan sebelum ada data nyata (tidak perlu migrasi data).
   - **Jika dilewati:** Data medis terbaca langsung dari database; melanggar PBI 33.

4. **Dua pencarian, dua aturan berbeda** (`TherapistAvailabilityController.php:180-184` vs `TherapistSearchController.php:68-72`)
   - **Apa ini:** `/terapis` (PBI 6) dan `/cari-terapis` (PBI 10) sama-sama menampilkan terapis.
   - **Masalah:** `/terapis` menyaring akun aktif dan terapis yang menawarkan layanan. `/cari-terapis` hanya mengecek `status = approved`. Terapis yang dinonaktifkan admin tetap muncul di `/cari-terapis` dan bisa dipesan.
   - **Perbaikan:** Satu scope `TherapistProfile::scopeListable()` (approved + user aktif + punya layanan) dan pakai di kedua controller. Ini sekaligus langkah awal "pencarian terpadu".
   - **Jika dilewati:** Pesanan masuk ke terapis yang sudah diblokir.

5. **Login membocorkan akun yang dinonaktifkan** (`Auth/LoginController.php:153-162`)
   - **Apa ini:** Pemeriksaan `is_active` dilakukan sebelum kata sandi dicek.
   - **Masalah:** Siapa pun yang mengetik email (tanpa sandi yang benar) bisa tahu bahwa email itu terdaftar dan sedang diblokir.
   - **Perbaikan:** Pindahkan cek `is_active` ke setelah `Auth::attempt` berhasil (lalu `Auth::logout()`), atau kirim kredensial `['is_active' => true]` ke `attempt`.
   - **Jika dilewati:** Kebocoran kecil data pengguna; mudah ditanyakan dosen saat uji keamanan.

## Sebaiknya diperbaiki

6. **Akun yang dinonaktifkan tetap bisa memakai sesinya** (`routes/web.php` grup `auth`)
   - **Masalah:** Middleware `role:` menolak akun nonaktif, tetapi `/profile` hanya memakai `auth`. Pengguna yang diblokir saat sedang login masih bisa mengubah profil.
   - **Perbaikan:** Tambahkan cek `is_active` di middleware global grup `auth` (atau pakai `role:customer,therapist,admin` untuk grup profil).

7. **Tarif hilang saat admin menonaktifkan layanan sementara** (`Therapist/PricingController.php:283-314`)
   - **Masalah:** `sync()` hanya berisi layanan aktif. Jika layanan "Refleksi" nonaktif sebentar lalu terapis menyimpan tarif, baris tarif Refleksi miliknya terhapus. Saat layanan diaktifkan lagi, tarifnya kosong.
   - **Perbaikan:** Lepas (`detach`) hanya layanan aktif yang tidak dicentang; jangan sentuh yang nonaktif.

8. **Approve/reject tanpa pengecekan status dan transaksi** (`Admin/TherapistVerificationController.php:620-667`)
   - **Masalah:** Klik "Setujui" dua kali menimpa `verified_at` dan mencatat dua log. Update status dan catatan audit tidak satu transaksi, jadi bisa ada perubahan tanpa log.
   - **Perbaikan:** Bungkus dengan `DB::transaction`, dan tolak bila status sudah sama.

9. **Foto profil lama dihapus sebelum foto baru tersimpan** (`ProfileController.php:512-519`)
   - **Masalah:** Jika penyimpanan foto baru gagal, foto lama sudah hilang.
   - **Perbaikan:** Simpan dulu yang baru, baru hapus yang lama.

10. **Pengecekan profil terapis ditulis tiga kali, di dua namespace** (`Terapis/*` vs `Therapist/*`)
    - **Masalah:** `TherapistScheduleController::therapistProfile()`, cek manual di `TimeSlotController`, dan `TherapistPortalController::profile()` melakukan hal yang sama. Folder `Terapis` dan `Therapist` berisi controller portal yang sama jenisnya.
    - **Perbaikan:** Pindahkan dua controller jadwal ke `Therapist/` dan turunkan dari `TherapistPortalController`. Fitur pesanan terapis Sprint 2 ikut di sana.

11. **Layout sementara masih dipakai** (`resources/views/layouts/sementara.blade.php`)
    - **Masalah:** `admin/audit-log` dan `terapis/jadwal` masih memakai layout darurat, berbeda dari layout admin/app. Melanggar DoD "palet & layout seragam".
    - **Perbaikan:** Pindahkan ke `layouts.admin` dan `layouts.app`, lalu hapus `sementara.blade.php`.

## Bagus bila sempat

12. **Jendela jadwal di profil 8 hari, bukan 7** (`TherapistProfileController.php:243-246`) — `today()` s.d. `today()+7` inklusif. Pakai `addDays(self::SCHEDULE_WINDOW_DAYS - 1)`.
13. **`/cari-terapis` memuat seluruh kolom user** (`TherapistAvailabilityController.php:180`) — pakai `user:id,name,avatar` seperti di `/terapis`.

---

**Kesimpulan:** Sehat untuk Sprint 1 (semua test lolos, celah kritis Sprint 1 sudah ditutup). Perbaiki **1–4 dulu**, karena fitur pemesanan Sprint 2 dibangun tepat di atasnya.

**Tidak diperiksa:** isi view Blade satu per satu, seeder, `config/`, aset frontend, dan perilaku di browser. Test hanya dijalankan dengan basis data uji bawaan.
