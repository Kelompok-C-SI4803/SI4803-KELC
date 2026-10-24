# Perencanaan Sprint 1 (Sprint 1 Backlog)

> **Proyek:** PijatNetra — Sistem Informasi Manajemen dan Pemesanan Layanan Terapi Pijat Tunanetra  
> **Kelompok:** A-C (SI-48-03)  
> **Durasi:** 2 Minggu (Sprint Cycle 1)  
> **Total Estimasi Jam:** 116 Jam  
> **Kapasitas Tim:** 7 Anggota (~16.5 Jam / Orang)

---

## 🎯 1. Tujuan Sprint (Sprint Goal)

> *"Membangun fondasi autentikasi pengguna berbasis peran, registrasi dan verifikasi berkas terapis tunanetra, pencarian dan penemuan layanan awal, serta manajemen jadwal operasional terapis dengan standar aksesibilitas dan keamanan data terenkripsi."*

---

## ⚖️ 2. Pembagian Beban Kerja Merata (7 Anggota Tim)

Total estimasi Sprint 1 adalah **116 Jam**. Dibagi rata ke **7 Anggota Kelompok** yang tercantum pada `modul 1/AnggotaKelompok.txt`, dengan rincian beban kerja sebagai berikut:

| No | Nama Anggota | NIM | PBI yang Ditugaskan | Estimasi Jam |
|:---:|:---|:---:|:---|:---:|
| 1 | **Rizky Saputra Al Amir** | 102022430003 | **PBI 1:** Autentikasi Pengguna & Pengelolaan Profil | **16 Jam** |
| 2 | **Ayya Fitriana Nafik** | 102022400216 | **PBI 2:** Registrasi Terapis & Unggah Berkas Verifikasi<br>+ **PBI 33-A:** Enkripsi & Proteksi Dokumen Legal | **16 Jam**<br>(12 + 4) |
| 3 | **Irfani Zahra** | 102022400144 | **PBI 3:** Admin Verifikasi Pendaftaran Terapis<br>+ **PBI 10:** Pencarian Wilayah & Slot Jam Tertentu | **16 Jam**<br>(8 + 8) |
| 4 | **Zahra Daniah** | 102022400118 | **PBI 5:** Dasbor Pemantauan Admin, Katalog Layanan & Komisi | **16 Jam** |
| 5 | **Muhammad Aditya Wildan** | 102022400055 | **PBI 6:** Pencarian & Filter Terapis Multifaktor<br>+ **PBI 33-B:** Arsitektur RBAC & Middleware Keamanan | **16 Jam**<br>(12 + 4) |
| 6 | **Ikhwan Nur Hidayat** | 102022400162 | **PBI 8:** Jam Kerja Mingguan & Manajemen Slot Waktu Terapis<br>+ **PBI 33-C:** Audit Logging & Pencatatan Aktivitas | **16 Jam**<br>(12 + 4) |
| 7 | **Rizaldy Ramadhan** | 102022430064 | **PBI 9:** Area Jangkauan Wilayah & Penentuan Tarif Terapis<br>+ **PBI 7:** Halaman Profil Lengkap Terapis, Tarif & Ulasan | **20 Jam**<br>(12 + 8) |
| **TOTAL** | **7 Anggota Kelompok A-C** | | **10 PBI (Sprint 1)** | **116 Jam** |

*Catatan: Pembagian beban sangat merata di mana 6 anggota mengemban tepat 16 jam kerja dan 1 anggota mengemban 20 jam kerja (selisih kecil yang saling melengkapi dalam integrasi profil-layanan).*

---

## 📋 3. Rincian Product Backlog Item (PBI) Sprint 1

---

### 🔹 PBI 1: Autentikasi Pengguna & Pengelolaan Profil
- **Epic:** Akun & Admin
- **Prioritas:** 1.0 (Tertinggi)
- **Estimasi:** 16 Jam
- **Penanggung Jawab:** **Rizky Saputra Al Amir (102022430003)**
- **User Story:**
  > *"Sebagai pengguna, saya ingin mendaftar, masuk, mengatur ulang kata sandi, dan mengelola profil saya agar saya dapat menggunakan platform sesuai peran saya secara aman."*
- **Kriteria Penerimaan (Acceptance Criteria):**
  1. Pengguna dapat mendaftar dengan nama, email unik, nomor telepon aktif, dan password yang aman.
  2. Sistem menyediakan login berbasis email dan password dengan perlindungan rate-limiting (throttle).
  3. Tersedia alur lupa password / reset kata sandi melalui token email.
  4. Pengguna dapat memperbarui nama, foto profil, dan nomor kontak di halaman profil.
- **Rincian Tugas Teknis:**
  - [x] Buat skema migrasi tabel `users` (tambahkan field nomor telepon, avatar, role enum).
  - [x] Implementasikan `AuthController` (register, login, logout, password reset) & `ProfileController`.
  - [x] Buat form Blade register dan login dengan standar aksesibilitas tinggi dan pesan error validasi yang jelas.
  - [x] Tulis Feature Test untuk skenario pendaftaran berhasil, validasi duplikasi email, login gagal, dan manajemen profil.

---

### 🔹 PBI 2: Registrasi Terapis & Unggah Dokumen Verifikasi
- **Epic:** Akun & Admin
- **Prioritas:** 1.0 (Tertinggi)
- **Estimasi:** 12 Jam (+ 4 Jam PBI 33-A = 16 Jam)
- **Penanggung Jawab:** **Ayya Fitriana Nafik (102022400216)**
- **User Story:**
  > *"Sebagai terapis, saya ingin mendaftar dan mengunggah dokumen verifikasi agar keahlian dan identitas saya terverifikasi secara resmi oleh admin."*
- **Kriteria Penerimaan (Acceptance Criteria):**
  1. Form pendaftaran terapis memiliki formulir khusus (keahlian, pengalaman tahunan, sertifikat keahlian, scan KTP/identitas).
  2. File upload mendukung format PDF, JPG, dan PNG dengan batasan ukuran maksimum 5MB.
  3. Dokumen verifikasi disimpan di direktori privat yang tidak dapat diakses publik secara langsung.
  4. Akun terapis berstatus awal `pending_verification` dan tidak dapat menerima pesanan sebelum diverifikasi admin.
- **Rincian Tugas Teknis:**
  - [ ] Buat tabel relasi `therapist_profiles` dan `therapist_documents`.
  - [ ] Buat antarmuka multi-step wizard pendaftaran terapis ramah pembaca layar.
  - [ ] Buat handler upload berkas ke storage privat (`storage/app/private/documents/`).
  - [ ] *(PBI 33-A)* Implementasikan enkripsi path berkas dan token verifikasi integritas file.

---

### 🔹 PBI 3: Persetujuan / Penolakan Pendaftaran Terapis oleh Admin
- **Epic:** Akun & Admin
- **Prioritas:** 2.0
- **Estimasi:** 8 Jam
- **Penanggung Jawab:** **Irfani Zahra (102022400144)** *(Bersama PBI 10 = 16 Jam)*
- **User Story:**
  > *"Sebagai admin, saya ingin menyetujui atau menolak pendaftaran terapis agar terapis yang berpraktik memenuhi kualifikasi mutu dan legalitas."*
- **Kriteria Penerimaan (Acceptance Criteria):**
  1. Admin dapat melihat daftar antrean pendaftaran terapis berstatus `pending`.
  2. Admin dapat melihat pratinjau berkas identitas dan sertifikat keahlian secara aman.
  3. Admin dapat menekan tombol **Setujui (Approve)** atau **Tolak (Reject)**.
  4. Jika ditolak, admin wajib menyertakan alasan penolakan yang akan dikirimkan kepada terapis.
- **Rincian Tugas Teknis:**
  - [ ] Buat view antarmuka admin untuk daftar verifikasi terapis.
  - [ ] Implementasikan endpoint controller `approveTherapist` dan `rejectTherapist`.
  - [ ] Tambahkan log audit admin saat aksi verifikasi dilakukan.
  - [ ] Tulis test pengujian perubahan status terapis dari `pending` ke `approved` / `rejected`.

---

### 🔹 PBI 5: Dasbor Pemantauan Admin, Katalog Layanan & Komisi
- **Epic:** Akun & Admin
- **Prioritas:** 3.0
- **Estimasi:** 16 Jam
- **Penanggung Jawab:** **Zahra Daniah (102022400118)**
- **User Story:**
  > *"Sebagai admin, saya ingin memiliki dasbor pemantauan serta dapat mengelola katalog layanan dan besaran komisi agar operasional platform berjalan teratur."*
- **Kriteria Penerimaan (Acceptance Criteria):**
  1. Dasbor admin menampilkan metrik ringkas: Total Pengguna, Terapis Terverifikasi, Terapis Pending, dan Total Transaksi.
  2. Admin dapat melakukan operasi CRUD pada katalog jenis layanan (misal: Pijat Tradisional, Pijat Refleksi, Terapi Cedera, Akupresur).
  3. Admin dapat mengatur besaran persentase komisi platform (misal default: 10% - 15%).
  4. Perubahan katalog dan komisi tercatat dalam riwayat konfigurasi.
- **Rincian Tugas Teknis:**
  - [ ] Buat controller `AdminDashboardController` dan view ringkasan metrik.
  - [ ] Buat tabel dan model `services` (nama layanan, deskripsi, durasi standar, estimasi harga dasar).
  - [ ] Buat antarmuka CRUD katalog layanan untuk admin.
  - [ ] Buat konfigurasi setting besaran persentase bagi hasil komisi platform.

---

### 🔹 PBI 6: Pencarian & Penyaringan Terapis Multifaktor
- **Epic:** Pencarian & Penemuan
- **Prioritas:** 2.0
- **Estimasi:** 12 Jam (+ 4 Jam PBI 33-B = 16 Jam)
- **Penanggung Jawab:** **Muhammad Aditya Wildan (102022400055)**
- **User Story:**
  > *"Sebagai pelanggan, saya dapat mencari dan menyaring terapis berdasarkan nama, lokasi, jenis layanan, harga, rating, dan ketersediaan agar saya menemukan terapis yang paling sesuai kebutuhan."*
- **Kriteria Penerimaan (Acceptance Criteria):**
  1. Pelanggan dapat memasukkan kata kunci nama terapis atau spesialisasi pijat.
  2. Tersedia filter checkbox jenis layanan, radius lokasi/wilayah kecamatan, rentang harga, dan bintang rating minimum.
  3. Hasil pencarian hanya menampilkan terapis yang sudah berstatus `approved`.
  4. Tampilan kartu hasil pencarian ramah aksesibilitas dengan kontras tajam.
- **Rincian Tugas Teknis:**
  - [ ] Buat query builder pencarian terapis dinamis pada `TherapistSearchController`.
  - [ ] Buat komponen Blade filter pencarian interaktif.
  - [ ] Tambahkan paginasi hasil pencarian dengan URL query parameters yang bersih.
  - [ ] *(PBI 33-B)* Pasang middleware RBAC untuk memisahkan hak akses halaman pelanggan dan admin.

---

### 🔹 PBI 7: Halaman Profil Detail Terapis, Tarif & Ulasan
- **Epic:** Pencarian & Penemuan
- **Prioritas:** 1.0
- **Estimasi:** 8 Jam
- **Penanggung Jawab:** **Rizaldy Ramadhan (102022430064)** *(Bersama PBI 9 = 20 Jam)*
- **User Story:**
  > *"Sebagai pelanggan, saya dapat melihat profil terapis, layanan yang ditawarkan, tarif, serta ulasan dari pelanggan terdahulu agar saya merasa yakin sebelum melakukan pemesanan."*
- **Kriteria Penerimaan (Acceptance Criteria):**
  1. Halaman detail terapis menampilkan bio singkat, sertifikasi resmi, rating rata-rata, dan total jam terbang terapi.
  2. Menampilkan daftar paket layanan beserta tarif per durasi waktu (60 menit, 90 menit, 120 menit).
  3. Menampilkan daftar ulasan dan testimoni pelanggan yang terverifikasi.
  4. Tombol aksi "Pesan Sekarang" terhubung ke pemilihan slot jadwal.
- **Rincian Tugas Teknis:**
  - [ ] Buat endpoint rute `/terapis/{id}` dan method `show` di controller.
  - [ ] Susun layout profil terapis yang jelas, modular, dan bebas efek glow visual.
  - [ ] Sambungkan daftar layanan dan ulasan rating terapis dari database.

---

### 🔹 PBI 8: Jam Kerja Mingguan & Manajemen Slot Waktu Terapis
- **Epic:** Manajemen Jadwal
- **Prioritas:** 1.0 (Tertinggi)
- **Estimasi:** 12 Jam (+ 4 Jam PBI 33-C = 16 Jam)
- **Penanggung Jawab:** **Ikhwan Nur Hidayat (102022400162)**
- **User Story:**
  > *"Sebagai terapis, saya dapat mengatur jam kerja mingguan serta membuka, menutup, atau memblokir slot waktu agar jadwal layanan saya teratur."*
- **Kriteria Penerimaan (Acceptance Criteria):**
  1. Terapis dapat menentukan hari kerja aktif mingguan (Senin - Minggu) dan jam mulai/selesai.
  2. Sistem secara otomatis memecah jam kerja menjadi slot-slot waktu (misal kelipatan 60 menit dengan jeda istirahat 15 menit).
  3. Terapis dapat mengubah status slot: `Available`, `Blocked` (istirahat), atau `Off`.
  4. Slot yang telah berstatus `Blocked` tidak akan muncul dalam opsi pemesanan pelanggan.
- **Rincian Tugas Teknis:**
  - [ ] Buat skema tabel `therapist_schedules` dan `time_slots`.
  - [ ] Buat antarmuka kalender mingguan terapis yang dapat dinavigasi menggunakan keyboard dan screen reader.
  - [ ] Buat endpoint API/controller untuk toggle status slot ketersediaan waktu.
  - [ ] *(PBI 33-C)* Buat logger aktivitas perubahan jadwal terapis untuk pencegahan sengketa.

---

### 🔹 PBI 9: Area Jangkauan Wilayah Layanan & Tarif Mandiri Terapis
- **Epic:** Manajemen Jadwal
- **Prioritas:** 2.0
- **Estimasi:** 12 Jam
- **Penanggung Jawab:** **Rizaldy Ramadhan (102022430064)** *(Bersama PBI 7 = 20 Jam)*
- **User Story:**
  > *"Sebagai terapis, saya dapat mengatur area wilayah layanan dan tarif saya agar pelanggan mengetahui batasan jangkauan dan biaya layanan saya."*
- **Kriteria Penerimaan (Acceptance Criteria):**
  1. Terapis dapat memilih daftar wilayah/kecamatan/kelurahan yang dapat dijangkaunya.
  2. Terapis dapat menyesuaikan tarif layanannya di atas batas harga dasar minimum yang ditetapkan platform.
  3. Biaya tambahan transportasi (jika ada ketentuan jangkauan tertentu) dapat dikonfigurasi secara transparan.
- **Rincian Tugas Teknis:**
  - [ ] Buat tabel relasi `therapist_service_areas` dan master data wilayah.
  - [ ] Buat formulir pengaturan wilayah operasional di portal terapis.
  - [ ] Validasi tarif terapis agar tidak berada di bawah harga acuan platform.

---

### 🔹 PBI 10: Pencarian Terapis Berdasarkan Wilayah & Slot Jam Tertentu
- **Epic:** Manajemen Jadwal
- **Prioritas:** 3.0
- **Estimasi:** 8 Jam
- **Penanggung Jawab:** **Irfani Zahra (102022400144)** *(Bersama PBI 3 = 16 Jam)*
- **User Story:**
  > *"Sebagai pelanggan, saya dapat mencari terapis yang ada di wilayah tertentu dan pada jam tertentu agar saya mendapatkan terapis yang langsung siap melayani sesuai jadwal saya."*
- **Kriteria Penerimaan (Acceptance Criteria):**
  1. Formulir pencarian cepat memiliki input pilihan Tanggal, Pilihan Jam, dan Pilihan Wilayah.
  2. Query hanya mengembalikan terapis yang wilayah kerjanya mencakup area tersebut dan memiliki slot `Available` pada tanggal/jam tersebut.
  3. Jika tidak ada terapis yang tersedia pada jam tersebut, sistem memberikan rekomendasi slot terdekat yang masih kosong.
- **Rincian Tugas Teknis:**
  - [ ] Integrasikan relasi pencarian antara tabel `therapist_schedules`, `time_slots`, dan `therapist_service_areas`.
  - [ ] Buat query filter ketersediaan slot `whereHas('slots', ...)` yang optimal.
  - [ ] Sajikan pesan alternatif jika jadwal yang dicari telah terisi.

---

### 🔹 PBI 33: Non-Fungsional: Keamanan, RBAC, Enkripsi Data & Audit Log
- **Epic:** Non-Fungsional
- **Prioritas:** 1.0 (Tertinggi)
- **Estimasi:** 12 Jam (Dibagi 3 Sub-Modul @ 4 Jam)
- **Penanggung Jawab:**
  - **PBI 33-A (4 Jam):** **Ayya Fitriana Nafik (102022400216)** — Enkripsi & Proteksi Dokumen Legal Terapis.
  - **PBI 33-B (4 Jam):** **Muhammad Aditya Wildan (102022400055)** — Arsitektur RBAC & Middleware Multi-Role.
  - **PBI 33-C (4 Jam):** **Ikhwan Nur Hidayat (102022400162)** — Audit Trail & Event Logging Admin.
- **User Story:**
  > *"Sebagai pengguna, saya dapat mengakses fitur sesuai peran saya dan yakin bahwa data sensitif serta pembayaran saya terlindungi melalui enkripsi, pembayaran yang aman, dan log audit transaksi serta aktivitas admin, sehingga data pribadi dan uang saya tidak disalahgunakan."*
- **Kriteria Penerimaan (Acceptance Criteria):**
  1. Akses halaman admin dilindungi middleware `role:admin`, terapis oleh `role:therapist`, dan pelanggan oleh `role:customer`.
  2. Data sensitif (nomor identitas, dokumen sertifikasi) terenkripsi di database dan disk.
  3. Setiap aksi persetujuan, penolakan, dan perubahan status tersimpan di tabel `audit_logs` dengan timestamp dan user ID.

---

## 🏁 4. Definition of Done (DoD) Sprint 1

Suatu PBI dinyatakan **SELESAI (DONE)** jika memenuhi kriteria berikut:
1. **Source Code:** Kode telah ditulis bersih, memenuhi standar PSR-12, dan di-commit menggunakan konvensi **Conventional Commits**.
2. **Acceptance Criteria:** Seluruh skenario acceptance criteria yang tercantum telah teruji dan berfungsi.
3. **No Glow & Strict Palette:** UI menggunakan palet warna Biru, Putih, Hitam tanpa efek blur/glow visual.
4. **Aksesibilitas:** Komponen formulir dan tombol memiliki atribut ARIA yang valid dan ramah navigasi keyboard.
5. **Testing:** Unit test / Feature test terkait telah dibuat dan berhasil lolos (`php artisan test`).
6. **Code Review:** Pull Request telah ditinjau dan disetujui minimal oleh 1 rekan satu tim sebelum di-merge ke branch `develop`. 
242: ---
243: 
244: ## 👥 5. Akun Dummy Pengujian Sprint 1 (*Placeholder Users*)
245: 
246: Untuk mempermudah pengujian seluruh alur kerja PBI Sprint 1 (Autentikasi, Verifikasi Berkas Terapis, Pemesanan, dan Hak Akses), jalankan `php artisan db:seed` untuk memuat akun uji coba berikut:
247: 
248: | Peran (*Role*) | Nama Pengguna | Alamat Email | Kata Sandi | Status Profil | PBI Terkait |
249: |:---|:---|:---|:---|:---|:---|
250: | **Admin** | Administrator PijatNetra | `admin@pijatnetra.id` | `password123` | `admin` / Aktif | PBI 3 (Verifikasi Berkas), PBI 5 (Katalog & Dasbor) |
251: | **Terapis** | Terapis Ahmad Hidayat | `terapis.ahmad@pijatnetra.id` | `password123` | `verified` / Aktif | PBI 7 (Profil Terapis), PBI 8 (Jadwal), PBI 9 (Area Layanan) |
252: | **Terapis** | Terapis Budi Santoso | `budi.therapist@gmail.com` | `password123` | `pending` / Menunggu | PBI 2 (Registrasi Terapis), PBI 3 (Verifikasi Admin) |
253: | **Pelanggan** | Siti Rahmawati | `pelanggan.siti@pijatnetra.id` | `password123` | `customer` / Aktif | PBI 1 (Profil & Auth), PBI 6 & 10 (Pencarian Jadwal) |
254: | **Nonaktif** | Akun Dinonaktifkan | `nonaktif@pijatnetra.id` | `password123` | `customer` / Nonaktif | PBI 1 & 33 (Uji Coba Proteksi Login Akun Diblokir) |
